#!/usr/bin/env bash
# Compatibility entry point for the full regression on the current branch.
exec bash "$(dirname -- "$0")/stage13.sh" "$@"
