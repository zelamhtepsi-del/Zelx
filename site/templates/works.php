<?php namespace ProcessWire;

// /works/ itself has no page: site/ready.php redirects it to /ceramics/ before rendering.
// Individual works are rendered by artwork.php.
throw new Wire404Exception();
