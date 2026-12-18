#!/usr/bin/env bash
# Runs the compare step of .github/workflows/shared-plugins.yml against copies of tests/shared-plugins/,
# one clean and one per kind of edit. Needs GH_TOKEN, yq, jq, curl and unzip.
set -euo pipefail

root=$(cd "$(dirname "$0")/.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

yq '.jobs.check.steps[] | select(.id == "compare") | .run' "$root/.github/workflows/shared-plugins.yml" > "$work/compare.sh"

export OWNER=trafficflowhq
export FOLDERS='wp-content/mu-plugins wp-content/plugins'
export EXCLUDE=trafficflow-not-a-release
export GITHUB_STEP_SUMMARY=''
plugin=wp-content/mu-plugins/trafficflow-mail-log
failures=0

# $1 case name, $2 expected exit code, $3 text the output must contain, $4 edit to the copy.
run_case() {
	local site="$work/$1"
	cp -R "$root/tests/shared-plugins" "$site"
	local code=0
	(cd "$site" && eval "$4" && bash "$work/compare.sh") > "$work/$1.log" 2>&1 || code=$?
	if [ "$code" -ne "$2" ] || ! grep -qF -- "$3" "$work/$1.log"; then
		echo "FAIL $1: exit $code, expected $2 and «$3». Output:"
		sed 's/^/    /' "$work/$1.log"
		failures=$((failures + 1))
	else
		echo "ok   $1"
	fi
}

run_case clean 0 "$plugin: same as release 1.0.0" ':'
run_case changed 1 "$plugin/includes/mode.php differs from release 1.0.0" "echo '// edited' >> $plugin/includes/mode.php"
run_case added 1 "$plugin/includes/extra.php is not in release 1.0.0" "echo '<?php' > $plugin/includes/extra.php"
run_case missing 1 "$plugin/includes/purge.php of release 1.0.0 is missing" "rm $plugin/includes/purge.php"
run_case unknown-version 1 'No release 9.9.9 in trafficflowhq/trafficflow-mail-log' "sed -i.bak 's/Version:\( *\)1.0.0/Version:\19.9.9/' $plugin/trafficflow-mail-log.php && rm $plugin/trafficflow-mail-log.php.bak"
run_case no-main-file 1 'has no trafficflow-mail-log.php' "rm $plugin/trafficflow-mail-log.php"
run_case not-excluded 1 'wp-content/plugins/trafficflow-not-a-release has no trafficflow-not-a-release.php' "export EXCLUDE=''"
run_case none-found 1 'No trafficflow-* folder found' "rm -r wp-content/mu-plugins/trafficflow-* wp-content/plugins/trafficflow-*"

exit $((failures > 0))
