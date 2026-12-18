#!/bin/sh
#
# Production entrypoint. Builds the framework caches at start, not at image
# build time: the config cache freezes environment variables, and those are
# only known once the container runs in its real environment.

set -e

php artisan optimize

# Replace the shell with the main process, so it receives stop signals directly.
exec "$@"
