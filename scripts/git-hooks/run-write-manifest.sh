#!/bin/sh
# Shared runner: refresh storage/app/deploy.json after pull/commit/checkout.
# Must not fail the git operation — log problems instead.
ROOT="$(git rev-parse --show-toplevel 2>/dev/null)" || exit 0
cd "$ROOT" || exit 0

HOOK_DIR="$ROOT/scripts/git-hooks"
LOG_DIR="$ROOT/storage/logs"
LOG="$LOG_DIR/deploy-manifest-hook.log"
mkdir -p "$LOG_DIR" 2>/dev/null || true

log() {
  echo "$(date '+%Y-%m-%dT%H:%M:%S%z') $*" >> "$LOG" 2>/dev/null || true
}

resolve_php() {
  if [ -n "${DEPLOY_PHP:-}" ] && [ -f "$DEPLOY_PHP" ]; then
    echo "$DEPLOY_PHP"
    return 0
  fi

  if [ -f "$HOOK_DIR/.php-cli" ]; then
    # strip CR (Windows) / whitespace
    p="$(tr -d '\r\n' < "$HOOK_DIR/.php-cli")"
    if [ -n "$p" ] && [ -f "$p" ]; then
      echo "$p"
      return 0
    fi
  fi

  if command -v php >/dev/null 2>&1; then
    command -v php
    return 0
  fi

  # Laragon (Git Bash path form)
  for base in /c/laragon/bin/php /d/laragon/bin/php; do
    [ -d "$base" ] || continue
    cand="$(ls -1 "$base"/php-*/php.exe 2>/dev/null | sort | tail -n 1)"
    if [ -n "$cand" ] && [ -f "$cand" ]; then
      echo "$cand"
      return 0
    fi
  done

  return 1
}

PHP="$(resolve_php)" || {
  log "php not found — run: php artisan deploy:install-git-hooks"
  exit 0
}

if ! "$PHP" "$ROOT/artisan" deploy:write-manifest >> "$LOG" 2>&1; then
  log "deploy:write-manifest failed using PHP=$PHP"
fi

exit 0
