#!/usr/bin/env bash
# Runs ON THE SERVER, sent over SSH by .github/workflows/*.yml (never from the web root).
#
#   remote.sh deploy   <release-id>           unpack incoming/release.tgz, back up, migrate, switch
#   remote.sh rollback [release-id] [--db <backup-id>]
#                                             no arguments: one release back; --db alone: restore the
#                                             database only (a safety dump is taken first)
#   remote.sh backup   [--files]              database dump (+ uploaded files with --files)
#   remote.sh status                          releases, current release, backups
#
# Layout (outside the web root):
#   $BASE/releases/<id>/           code of each release (wire/, site/, index.php …)
#   $BASE/shared/assets/           site/assets of every release: uploaded photos, cache, sessions, logs
#   $BASE/shared/config-local.php  database credentials and salts (written once by the installer)
#   $BASE/shared/.htpasswd         login for the closed test site
#   $BASE/backups/<stamp>/         db.sql.gz (+ files.tgz), release.txt
#   $DEPLOY_PATH  ->  symlink to the current release (switched atomically)
#
# Environment (set by the workflow; passwords come only over the SSH channel):
#   DEPLOY_PATH PHP_BIN SITE_ENV HOST_RU HOST_EN SITE_SCHEME KEEP_RELEASES KEEP_BACKUPS
#   DB_HOST DB_PORT DB_NAME DB_USER DB_PASSWORD (first install)
#   ADMIN_USER ADMIN_EMAIL ADMIN_PATH ADMIN_PASSWORD (first install)
#   AUTH_HTPASSWD (htpasswd line for the closed test site; empty = no password protection)
#   ALIAS_PATHS (production: other docroots, e.g. the .com site folder, linked to the same release)
#
# incoming/media.tgz (optional): photos for the first fill (deploy/fetch-media.py), unpacked into
# $SHARED/import/initial and imported once by site/setup/seed-initial.php.
set -euo pipefail
umask 022

: "${DEPLOY_PATH:?DEPLOY_PATH is required}"
PHP_BIN="${PHP_BIN:-php}"
SITE_ENV="${SITE_ENV:-staging}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
KEEP_BACKUPS="${KEEP_BACKUPS:-15}"
DEPLOY_PATH="${DEPLOY_PATH%/}"
SITE_NAME="$(basename "$DEPLOY_PATH")"
BASE="${DEPLOY_BASE:-$(dirname "$(dirname "$DEPLOY_PATH")")/deploy/$SITE_NAME}"
INCOMING="$BASE/incoming"
SHARED="$BASE/shared"
MYCNF="$SHARED/.my.cnf"

log() { printf '[%s] %s\n' "$(date '+%H:%M:%S')" "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

case "$DEPLOY_PATH" in
	*/asiyabareeva.ru|*/asiyabareeva.com|*/www.asiyabareeva.ru|*/www.asiyabareeva.com)
		[ "$SITE_ENV" = production ] || die "refusing to touch a main domain ($DEPLOY_PATH) from a $SITE_ENV deploy" ;;
esac

mkdir -p "$BASE/releases" "$BASE/backups" "$INCOMING" "$SHARED/assets"
chmod 700 "$BASE/backups" "$INCOMING"

lock() {
	mkdir "$BASE/.lock" 2>/dev/null || die "another deploy is running (remove $BASE/.lock if it is stale)"
	trap 'rmdir "$BASE/.lock" 2>/dev/null || true' EXIT
}

current_release() {
	if [ -L "$DEPLOY_PATH" ]; then basename "$(readlink "$DEPLOY_PATH")"; fi
}

# Values from the site's own config-local.php (so no password lives in this script or on the command line).
site_config() {
	SHARED_CONFIG="$SHARED/config-local.php" "$PHP_BIN" -r '
		define("PROCESSWIRE", 1);
		$config = new stdClass();
		$config->site = [];
		include getenv("SHARED_CONFIG");
		$q = fn($v) => "\"" . addcslashes((string) $v, "\\\"") . "\"";
		if ($argv[1] === "name") { echo $config->dbName; exit; }
		echo "[client]\nhost=", $config->dbHost, "\nport=", $config->dbPort, "\nuser=", $q($config->dbUser),
			"\npassword=", $q($config->dbPass), "\ndefault-character-set=utf8mb4\n";
	' "$1"
}

write_mycnf() {
	[ -f "$SHARED/config-local.php" ] || return 1
	site_config cnf > "$MYCNF.tmp"
	chmod 600 "$MYCNF.tmp"
	mv "$MYCNF.tmp" "$MYCNF"
}

db_name() { site_config name; }

backup() {
	local with_files="${1:-}" stamp dir
	stamp="$(date '+%Y%m%d-%H%M%S')"
	dir="$BASE/backups/$stamp"
	mkdir -p "$dir"
	current_release > "$dir/release.txt" || true
	if write_mycnf; then
		local extra=()
		# MySQL 8 with GTID would write SET @@GLOBAL.GTID_PURGED, which a hosting user cannot restore.
		mysqldump --help 2>/dev/null | grep -q -- '--set-gtid-purged' && extra+=(--set-gtid-purged=OFF)
		mysqldump --defaults-extra-file="$MYCNF" --single-transaction --quick --no-tablespaces \
			"${extra[@]}" "$(db_name)" | gzip -6 > "$dir/db.sql.gz"
		log "database backup: backups/$stamp/db.sql.gz ($(du -h "$dir/db.sql.gz" | cut -f1))"
	else
		log "no site installed yet: nothing to back up"
	fi
	if [ "$with_files" = "--files" ]; then
		tar -C "$SHARED/assets" -czf "$dir/files.tgz" files
		log "files backup: backups/$stamp/files.tgz ($(du -h "$dir/files.tgz" | cut -f1))"
	fi
	chmod -R go-rwx "$dir"
	LAST_BACKUP="$stamp"
}

prune() {
	local keep="$1" dir="$2" skip="${3:-}"
	# Newest first; keep $keep entries and never the one in use.
	ls -1t "$dir" 2>/dev/null | tail -n "+$((keep + 1))" | while read -r old; do
		[ -n "$old" ] && [ "$old" != "$skip" ] && rm -rf "${dir:?}/$old" && log "removed old $(basename "$dir")/$old"
	done
}

switch_to() {
	local release="$1"
	[ -d "$BASE/releases/$release" ] || die "release $release not found"
	if [ -e "$DEPLOY_PATH" ] && [ ! -L "$DEPLOY_PATH" ]; then
		# First deploy: the hosting panel created a real folder. Keep it, then replace it with a link.
		local keep="$BASE/backups/original-docroot-$(date '+%Y%m%d-%H%M%S')"
		mv "$DEPLOY_PATH" "$keep"
		log "kept the original site folder as ${keep#$BASE/}"
	fi
	ln -sfn "$BASE/releases/$release" "$DEPLOY_PATH.next"
	mv -T "$DEPLOY_PATH.next" "$DEPLOY_PATH"
	log "live release: $release"
}

# Production: another site folder of the hosting panel (e.g. asiyabareeva.com) serves the same release.
link_aliases() {
	[ "$SITE_ENV" = production ] || return 0
	local alias
	for alias in ${ALIAS_PATHS:-}; do
		alias="${alias%/}"
		[ "$alias" = "$DEPLOY_PATH" ] && continue
		if [ -L "$alias" ] && [ "$(readlink "$alias")" = "$DEPLOY_PATH" ]; then continue; fi
		if [ -e "$alias" ] && [ ! -L "$alias" ]; then
			local keep="$BASE/backups/original-$(basename "$alias")-$(date '+%Y%m%d-%H%M%S')"
			mv "$alias" "$keep"
			log "kept the original folder of $(basename "$alias") as ${keep#$BASE/}"
		fi
		ln -sfn "$DEPLOY_PATH" "$alias.next"
		mv -T "$alias.next" "$alias"
		log "$(basename "$alias") -> $(basename "$DEPLOY_PATH")"
	done
}

# Production: give the alias folders back to the hosting panel as plain folders (for example, so that the panel
# can issue a Let's Encrypt certificate for asiyabareeva.com). The last kept original folder comes back if there
# is one, otherwise an empty folder. The next deploy (or link-aliases) links them to the site again.
unlink_aliases() {
	[ "$SITE_ENV" = production ] || die "unlink-aliases is for the main site only"
	local alias keep
	for alias in ${ALIAS_PATHS:-}; do
		alias="${alias%/}"
		[ "$alias" = "$DEPLOY_PATH" ] && continue
		[ -L "$alias" ] || { log "$(basename "$alias") is already a plain folder"; continue; }
		rm "$alias"
		keep="$(ls -1dt "$BASE/backups/original-$(basename "$alias")-"* 2>/dev/null | head -n 1 || true)"
		if [ -n "$keep" ] && [ -d "$keep" ]; then
			mv "$keep" "$alias"
			log "$(basename "$alias"): plain folder again (restored ${keep#$BASE/})"
		else
			mkdir -p "$alias"
			log "$(basename "$alias"): plain empty folder"
		fi
	done
}

staging_htaccess() {
	local file="$1/.htaccess"
	if [ -n "${AUTH_HTPASSWD:-}" ]; then
		printf '%s\n' "$AUTH_HTPASSWD" > "$SHARED/.htpasswd.tmp"
		chmod 644 "$SHARED/.htpasswd.tmp"
		mv "$SHARED/.htpasswd.tmp" "$SHARED/.htpasswd"
	fi
	[ "$SITE_ENV" = production ] && return 0
	[ -s "$SHARED/.htpasswd" ] || die "the test site must be password protected: AUTH_HTPASSWD is empty and $SHARED/.htpasswd does not exist"
	# Appended (not prepended): ProcessWire reads the @htaccessVersion line at the top of the file.
	cat >> "$file" <<HTACCESS

# ---- Closed test site: added by deploy/remote.sh, never in production ----
AuthType Basic
AuthName "Test site"
AuthUserFile "$SHARED/.htpasswd"
<If "%{REQUEST_URI} !~ m#^/\\.well-known/#">
  Require valid-user
</If>
<IfModule mod_headers.c>
  Header always set X-Robots-Tag "noindex, nofollow, noarchive"
</IfModule>
HTACCESS
}

install_site() {
	local release_dir="$1"
	: "${DB_NAME:?}" "${DB_USER:?}" "${DB_PASSWORD:?DB_PASSWORD secret is required for the first install}"
	: "${ADMIN_USER:?}" "${ADMIN_EMAIL:?ADMIN_EMAIL variable is required for the first install}" "${ADMIN_PATH:?}"
	: "${ADMIN_PASSWORD:?ADMIN_PASSWORD secret is required for the first install}"
	log "first install into database $DB_NAME"
	ASIYA_DB_PASS="$DB_PASSWORD" ASIYA_ADMIN_PASS="$ADMIN_PASSWORD" "$PHP_BIN" "$release_dir/site/setup/install.php" \
		--db-host="${DB_HOST:-127.0.0.1}" --db-port="${DB_PORT:-3306}" --db-name="$DB_NAME" --db-user="$DB_USER" \
		--admin-user="$ADMIN_USER" --admin-email="$ADMIN_EMAIL" --admin-path="$ADMIN_PATH" \
		--env="$SITE_ENV" --host-ru="$HOST_RU" --host-en="$HOST_EN" --scheme="${SITE_SCHEME:-https}"
	[ -f "$SHARED/config-local.php" ] || die "installer did not write config-local.php"
	chmod 640 "$SHARED/config-local.php"
}

deploy() {
	local id="${1:?release id required}" release_dir tmp
	[[ "$id" =~ ^[A-Za-z0-9._-]+$ ]] || die "bad release id"
	[ -f "$INCOMING/release.tgz" ] || die "incoming/release.tgz not found"
	lock
	command -v mysqldump >/dev/null || die "mysqldump not found on the server: backups are impossible"
	command -v "$PHP_BIN" >/dev/null || die "PHP CLI '$PHP_BIN' not found (set the PHP_BIN variable)"
	release_dir="$BASE/releases/$id"
	tmp="$release_dir.tmp"
	rm -rf "$tmp"
	mkdir -p "$tmp"
	tar -xzf "$INCOMING/release.tgz" -C "$tmp"
	rm -f "$INCOMING/release.tgz"

	# Shared, persistent parts: photos and other uploads, cache, sessions; database settings.
	rm -rf "$tmp/site/assets" "$tmp/site/config-local.php"
	ln -s "$SHARED/assets" "$tmp/site/assets"
	ln -s "$SHARED/config-local.php" "$tmp/site/config-local.php"
	for dir in files cache logs backups sessions; do mkdir -p "$SHARED/assets/$dir"; done
	rm -rf "$SHARED/assets/cache/FileCompiler"  # compiled copies of the previous release's code
	staging_htaccess "$tmp"
	rm -rf "$release_dir"
	mv "$tmp" "$release_dir"

	local previous; previous="$(current_release || true)"
	if [ -f "$SHARED/config-local.php" ]; then
		backup
	else
		install_site "$release_dir"
		write_mycnf
	fi

	log "content model (schema.php)"
	(cd "$release_dir" && "$PHP_BIN" site/setup/schema.php)
	# Second run: completes what a fresh install cannot store in the process that adds languages
	# (English titles); on an existing site it prints only "Schema is up to date."
	(cd "$release_dir" && "$PHP_BIN" site/setup/schema.php)
	log "press and organisations (seed-press.php, adds only what is missing)"
	(cd "$release_dir" && "$PHP_BIN" site/setup/seed-press.php)
	if [ -f "$INCOMING/media.tgz" ]; then
		rm -rf "$SHARED/import/initial.tmp"
		mkdir -p "$SHARED/import/initial.tmp"
		tar -xzf "$INCOMING/media.tgz" -C "$SHARED/import/initial.tmp"
		rm -rf "$SHARED/import/initial" "$INCOMING/media.tgz"
		mv "$SHARED/import/initial.tmp" "$SHARED/import/initial"
		chmod -R go-rwx "$SHARED/import"
	fi
	log "first fill (seed-initial.php, creates each page once)"
	(cd "$release_dir" && "$PHP_BIN" site/setup/seed-initial.php "$SHARED/import/initial")
	log "owner's requested content (seed-changes.php, each change once)"
	(cd "$release_dir" && "$PHP_BIN" site/setup/seed-changes.php)

	switch_to "$id"
	link_aliases
	log "image sizes for new photos (the rest is done in the background)"
	(cd "$release_dir" && timeout 600 "$PHP_BIN" site/setup/warm-images.php 540) || log "image sizes: continuing in the background"
	[ -n "$previous" ] && log "previous release: $previous (rollback: remote.sh rollback $previous)"
	prune "$KEEP_RELEASES" "$BASE/releases" "$id"
	prune "$KEEP_BACKUPS" "$BASE/backups"
	log "done"
}

rollback() {
	local target="" db=""
	while [ $# -gt 0 ]; do
		case "$1" in
			--db) db="${2:?backup id after --db}"; shift 2 ;;
			*) target="$1"; shift ;;
		esac
	done
	lock
	local current; current="$(current_release || true)"
	if [ -z "$target" ] && [ -n "$db" ]; then
		target="$current"  # database only: keep the code that is live
	elif [ -z "$target" ]; then
		# One step back: release ids start with the UTC time of the build, so name order is deploy order.
		target="$(ls -1 "$BASE/releases" | grep -v '\.tmp$' | awk -v cur="$current" '$0 < cur' | tail -n 1)"
		[ -n "$target" ] || die "no earlier release than $current"
	fi
	if [ -n "$db" ]; then
		[ -f "$BASE/backups/$db/db.sql.gz" ] || die "backup $db has no db.sql.gz"
		backup  # a safety copy of the database as it is now
		log "restoring database from backups/$db (safety copy: backups/$LAST_BACKUP)"
		gunzip -c "$BASE/backups/$db/db.sql.gz" | mysql --defaults-extra-file="$MYCNF" "$(db_name)"
	fi
	if [ "$target" != "$current" ]; then
		switch_to "$target"
		log "switched from ${current:-none} to $target"
	fi
}

status() {
	echo "live:     $(current_release || echo '-')"
	echo "releases: $(ls -1t "$BASE/releases" 2>/dev/null | tr '\n' ' ')"
	echo "backups:  $(ls -1t "$BASE/backups" 2>/dev/null | tr '\n' ' ')"
	df -h "$BASE" 2>/dev/null | tail -n 1 || true
	du -sh "$SHARED/assets/files" 2>/dev/null || true
}

command="${1:-status}"; shift || true
case "$command" in
	deploy) deploy "$@" ;;
	rollback) rollback "$@" ;;
	backup) lock; backup "${1:-}" ;;
	status) status ;;
	unlink-aliases) lock; unlink_aliases ;;
	link-aliases) lock; link_aliases ;;
	*) die "unknown command: $command" ;;
esac
