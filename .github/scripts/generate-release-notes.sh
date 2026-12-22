#!/usr/bin/env bash
set -euo pipefail

if [[ $# -lt 1 || $# -gt 2 ]]; then
  echo "Usage: $0 <tag> [output-file]" >&2
  exit 1
fi

TAG="$1"
OUTPUT="${2:-release-notes.md}"

if [[ -z "${GITHUB_REPOSITORY:-}" ]]; then
  REMOTE_URL="$(git remote get-url origin)"
  if [[ "${REMOTE_URL}" =~ ^git@[^:]+:(.+)$ ]]; then
    GITHUB_REPOSITORY="${BASH_REMATCH[1]}"
  elif [[ "${REMOTE_URL}" =~ ^https?://[^/]+/(.+)$ ]]; then
    GITHUB_REPOSITORY="${BASH_REMATCH[1]}"
  else
    echo "Unable to determine GitHub repository from origin remote: ${REMOTE_URL}" >&2
    exit 1
  fi
  GITHUB_REPOSITORY="${GITHUB_REPOSITORY%.git}"
fi

SERVER_URL="${GITHUB_SERVER_URL:-https://github.com}"
REPO_URL="${SERVER_URL}/${GITHUB_REPOSITORY}"

# Find the closest reachable release tag, ignoring the tag being released so
# rerunning a release still produces a valid changelog.
PREV_TAG="$(git describe --tags --abbrev=0 --match 'v[0-9]*' --exclude "${TAG}" HEAD 2>/dev/null || true)"

{
  echo "## Changes"
  echo

  if [[ -n "${PREV_TAG}" ]]; then
    echo "Commits since [\`${PREV_TAG}\`](${REPO_URL}/releases/tag/${PREV_TAG}):"
    echo
    RANGE="${PREV_TAG}..HEAD"
  else
    echo "All commits:"
    echo
    RANGE="HEAD"
  fi

  git log --reverse --pretty=format:"- %s ([%h](${REPO_URL}/commit/%H))" "${RANGE}"
  echo

  if [[ -n "${PREV_TAG}" ]]; then
    echo
    echo "**Full Changelog**: ${REPO_URL}/compare/${PREV_TAG}...${TAG}"
  fi
} > "${OUTPUT}"
