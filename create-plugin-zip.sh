#!/usr/bin/env bash
#
# WordPress "Installation failed. No valid plugins were found" usually means: missing bootstrap
# PHP in the zip root folder, or the archive has no single top-level directory, or a stale zip was
# re-used (zip -r merges). This script rm -f's the output zip first; verify_zip_output checks structure.
#
# LandTech Extras for Elementor — bootstrap file: landtech-extras.php (not committed copies under scripts/).
#
# WordPress.org package only. This script does not bake license credentials.
# Premium zips are built by LandTech-Extras-For-Elementor-Premium/create-plugin-zip.sh.
#
# Usage:
#   ./create-plugin-zip.sh                # writes DIST/landtech-extras-for-elementor-<version>.zip
#   ./create-plugin-zip.sh -o ~/out.zip
#
# Optional:
#   LANDTECH_EXTRAS_ZIP_FILE_BASENAME  Override zip filename stem (default: landtech-extras-for-elementor)
#   LANDTECH_EXTRAS_ZIP_INNER_FOLDER   Override folder name inside the zip (default: landtech-extras-for-elementor)
#   LANDTECH_EXTRAS_ZIP_OUT_DIR          Override output directory (default: ./DIST)
#
# CSS note: WordPress loads assets/css/frontend.min.css (and frontend-rtl.min.css) unless
# SCRIPT_DEBUG is true. After editing frontend.css / frontend-rtl.css, regenerate the .min
# files before zipping, e.g.:
#   npx --yes clean-css-cli -o assets/css/frontend.min.css assets/css/frontend.css
#   npx --yes clean-css-cli -o assets/css/frontend-rtl.min.css assets/css/frontend-rtl.css
# The script warns if a source .css is newer than its .min.css peer.
#
# Optional: LANDTECH_EXTRAS_ZIP_FAIL_ON_STALE_MIN=1 aborts the zip when minified CSS or frontend.min.js is stale
# (override with LANDTECH_EXTRAS_ZIP_ALLOW_STALE_MIN=1).
#

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# Pinned. macOS pwd keeps whatever casing was used to cd in, and a derived basename
# has shipped the plugin under more than one folder name.
PLUGIN_SLUG="${LANDTECH_EXTRAS_ZIP_INNER_FOLDER:-landtech-extras-for-elementor}"
ZIP_FILE_BASE="${LANDTECH_EXTRAS_ZIP_FILE_BASENAME:-landtech-extras-for-elementor}"
DIST_DIR="${LANDTECH_EXTRAS_ZIP_OUT_DIR:-${SCRIPT_DIR}/DIST}"
TEMP_DIR="${SCRIPT_DIR}/.zip-pack-$$"
TEMP_PLUGIN="${TEMP_DIR}/${PLUGIN_SLUG}"

read_version() {
	local main_file="${SCRIPT_DIR}/landtech-extras.php"
	if [[ ! -f "${main_file}" ]]; then
		echo "unknown"
		return
	fi
	grep -m1 -E '^\s*\*\s*Version:' "${main_file}" | sed -E 's/.*Version:[[:space:]]+//' | tr -d '\r\n' || echo "unknown"
}

# Verify the temp tree contains files required at runtime and catch stale minified CSS.
verify_pack_artifacts() {
	local base="${TEMP_PLUGIN}"
	local 	req=(
		"landtech-extras.php"
		"includes/landtech-extras-bootstrap-guard.php"
		"includes/playground-demo-seeder.php"
		"includes/class-ltxe-playground-demo-seeder.php"
		"readme.txt"
		"assets/blueprints/blueprint.json"
		"modules/posts/widgets/posts.php"
		"modules/posts/widgets/posts-base.php"
		"modules/schema/widgets/faq-schema.php"
		"assets/js/viewport-bridge.js"
		"includes/display-conditions/viewport-visibility-bootstrap.php"
		"modules/display-conditions/viewport-breakpoints.php"
		"modules/display-conditions/conditions/viewport.php"
		"modules/tabs/module.php"
		"modules/tabs/widgets/tabs.php"
		"modules/table-of-contents/module.php"
		"modules/table-of-contents/widgets/table-of-contents.php"
		"assets/js/tabs.js"
		"assets/css/tabs.css"
		"assets/js/table-of-contents.js"
		"assets/css/table-of-contents.css"
		"schema/schema-validator.php"
		"includes/plugin.php"
		"includes/search-rest-controller.php"
		"includes/search-term-options-rest.php"
		"assets/js/landtech-extras-calendar-schedule-x.js"
		"assets/js/table-csv-editor.js"
		"schema/schema-builder.php"
		"assets/css/frontend.css"
		"assets/css/frontend.min.css"
		"assets/css/frontend-rtl.css"
		"assets/css/frontend-rtl.min.css"
		"modules/posts/skins/presets/skin-posts-preset-base.php"
	)
	local f
	for f in "${req[@]}"; do
		if [[ ! -f "${base}/${f}" ]]; then
			echo "Error: required file missing from pack: ${f}" >&2
			exit 1
		fi
	done
	local pc
	pc="$(find "${base}/modules/posts/skins/presets" -maxdepth 1 -type f -name 'skin-posts-*.php' 2>/dev/null | wc -l | tr -d ' ')"
	if [[ "${pc}" -lt 11 ]]; then
		echo "Error: expected 11 preset/skin PHP files in modules/posts/skins/presets/, found ${pc}" >&2
		exit 1
	fi
	local lib_dir
	for lib_dir in \
		anime glightbox splitting infinite-scroll tablesorter isotope packery \
		jquery-bridget outlayer ev-emitter get-size fizzy-ui-utils matches-selector masonry-layout \
		leaflet schedule-x preact temporal-polyfill lottie-player wavesurfer; do
		if [[ ! -f "${base}/assets/lib/${lib_dir}/README.txt" ]]; then
			echo "Error: missing assets/lib/${lib_dir}/README.txt (WordPress.org bundled-library provenance)." >&2
			exit 1
		fi
	done
	local pkgd_count
	pkgd_count="$(find "${base}/assets/lib" -name '*.pkgd.js' 2>/dev/null | wc -l | tr -d ' ')"
	if [[ "${pkgd_count}" != "0" ]]; then
		echo "Error: .pkgd.js bundles are not permitted under assets/lib/." >&2
		exit 1
	fi
	local pair src dst
	for pair in \
		"assets/css/frontend.css:assets/css/frontend.min.css" \
		"assets/css/frontend-rtl.css:assets/css/frontend-rtl.min.css"; do
		src="${base}/${pair%%:*}"
		dst="${base}/${pair##*:}"
		if [[ -f "${src}" && -f "${dst}" && "${src}" -nt "${dst}" ]]; then
			echo "WARNING: ${pair##*:} is older than ${pair%%:*}. Rebuild minified CSS or the zip ships stale styles when SCRIPT_DEBUG is off (Elementor loads .min)." >&2
			if [[ -n "${LANDTECH_EXTRAS_ZIP_FAIL_ON_STALE_MIN:-}" && "${LANDTECH_EXTRAS_ZIP_ALLOW_STALE_MIN:-}" != "1" ]]; then
				echo "Abort: set LANDTECH_EXTRAS_ZIP_ALLOW_STALE_MIN=1 to override, or regenerate .min files." >&2
				exit 1
			fi
		fi
	done
	local jspair jssrc jsdst
	for jspair in \
		"assets/js/frontend.js:assets/js/frontend.min.js"; do
		jssrc="${base}/${jspair%%:*}"
		jsdst="${base}/${jspair##*:}"
		if [[ -f "${jssrc}" && -f "${jsdst}" && "${jssrc}" -nt "${jsdst}" ]]; then
			echo "WARNING: ${jspair##*:} is older than ${jspair%%:*}. Rebuild minified JS or SCRIPT_DEBUG=false sites load stale bundles." >&2
			if [[ -n "${LANDTECH_EXTRAS_ZIP_FAIL_ON_STALE_MIN:-}" && "${LANDTECH_EXTRAS_ZIP_ALLOW_STALE_MIN:-}" != "1" ]]; then
				echo "Abort: set LANDTECH_EXTRAS_ZIP_ALLOW_STALE_MIN=1 to override, or regenerate frontend.min.js." >&2
				exit 1
			fi
		fi
	done
}

# Confirm the archive is WordPress-installable: one root folder, bootstrap file, Plugin Name header.
verify_zip_output() {
	local z="${OUT_ZIP}"
	local main_relpath="${ZIP_PREFIX}/landtech-extras.php"
	if [[ ! -f "${z}" ]]; then
		echo "Error: zip was not created: ${z}" >&2
		exit 1
	fi
	if ! unzip -tq "${z}" >/dev/null; then
		echo "Error: zip integrity test failed: ${z}" >&2
		exit 1
	fi
	# Use grep -c (not -q) so the zip listing pipe is drained under bash pipefail;
	# otherwise unzip can get SIGPIPE when grep exits early after the first match.
	found_count="$(unzip -Z1 "${z}" 2>/dev/null | grep -Fxc "${main_relpath}" || true)"
	if [[ "${found_count}" -ne 1 ]]; then
		echo "Error: ${main_relpath} missing from zip (WordPress reports no valid plugin when bootstrap file is absent)." >&2
		exit 1
	fi
	local uniq_root_count
	uniq_root_count="$(unzip -Z1 "${z}" 2>/dev/null | awk -F/ 'NF >= 1 && $1 != "" { print $1 }' | sort -u | wc -l | tr -d ' ')"
	if [[ "${uniq_root_count}" != "1" ]]; then
		echo "Error: zip must contain exactly one top-level directory (found ${uniq_root_count}). Check excludes or temp tree." >&2
		exit 1
	fi
	local r1
	r1="$(unzip -Z1 "${z}" 2>/dev/null | awk -F/ 'NF >= 1 && $1 != "" { print $1; exit }' || true)"
	if [[ "${r1}" != "${ZIP_PREFIX}" ]]; then
		echo "Error: zip root folder is \"${r1}\", expected \"${ZIP_PREFIX}\" (set LANDTECH_EXTRAS_ZIP_INNER_FOLDER to match repo layout)." >&2
		exit 1
	fi
	local hdr
	hdr="$(unzip -p "${z}" "${main_relpath}" 2>/dev/null | sed -n '1,45p' || true)"
	if ! grep -q 'Plugin Name:' <<< "${hdr}"; then
		echo "Error: ${main_relpath} has no Plugin Name header in zip (WordPress ignores such packages)." >&2
		exit 1
	fi
}

# Fail if distribution zip contains dev-only trees (SVN deploy uses rsync, not this zip — still guard manual uploads).
verify_zip_forbidden_paths() {
	local z="${OUT_ZIP}"
	local zip_prefix="${ZIP_PREFIX}"
	local -a forbidden_patterns=(
		"/${zip_prefix}/node_modules/"
		"/${zip_prefix}/vendor/"
		"/${zip_prefix}/scripts/"
		"/${zip_prefix}/tests/"
		"/${zip_prefix}/assets/src/"
		"/${zip_prefix}/assets/blog/"
		"/${zip_prefix}/wordpress-org-assets/"
		"/${zip_prefix}/.plugin-check/"
		"/${zip_prefix}/.git/"
		"/${zip_prefix}/.cursor/"
		"/${zip_prefix}/.github/"
		"/${zip_prefix}/DIST/"
		"${zip_prefix}/assets/blueprints/.htaccess"
		"${zip_prefix}/.wp-env.override.json"
		"${zip_prefix}/.wp-env/"
		"${zip_prefix}/.env"
		"${zip_prefix}/.npmrc"
	)
	local listing pattern hit entry base
	listing="$(unzip -Z1 "${z}" 2>/dev/null || true)"
	for pattern in "${forbidden_patterns[@]}"; do
		hit="$(grep -F "${pattern}" <<< "${listing}" | head -n 3 || true)"
		if [[ -n "${hit}" ]]; then
			echo "Error: distribution zip must not contain dev-only path ${pattern}" >&2
			echo "${hit}" >&2
			exit 1
		fi
	done
	while IFS= read -r entry; do
		[[ -z "${entry}" ]] && continue
		base="${entry##*/}"
		case "${base}" in
			.wp-env.json | .wp-env.override.json | .env | .npmrc | .nvmrc | .node-version | auth.json | .editorconfig | .DS_Store | Thumbs.db | .phpcs.cache | phpstan.neon | phpstan.neon.dist | Dockerfile | docker-compose.yml | docker-compose.yaml)
				echo "Error: distribution zip must not contain ${entry}" >&2
				exit 1
				;;
		esac
		case "${entry}" in
			*/.wp-env | */.wp-env/* | */.env.* | *.env.* | *.local | *.md | *.map | *.log | *.sql | *.bak | *.orig | *.swp | *.swo)
				echo "Error: distribution zip must not contain dev-only file ${entry}" >&2
				exit 1
				;;
		esac
	done <<< "${listing}"
}

# Local-only and developer files. WordPress.org Plugin Check flags these, and
# several can hold machine paths or secrets.
prune_non_distribution_files() {
	local root="${1:?}"
	find "${root}" \
		\( \
			-name '.wp-env' -o \
			-name '.wp-env.json' -o \
			-name '.wp-env.override.json' -o \
			-name '.env' -o \
			-name '.npmrc' -o \
			-name '.nvmrc' -o \
			-name '.node-version' -o \
			-name 'auth.json' -o \
			-name '.editorconfig' -o \
			-name '.DS_Store' -o \
			-name 'Thumbs.db' -o \
			-name '.phpcs.cache' -o \
			-name 'phpstan.neon' -o \
			-name 'phpstan.neon.dist' -o \
			-name 'Dockerfile' -o \
			-name 'docker-compose.yml' -o \
			-name 'docker-compose.yaml' -o \
			-name 'coverage' -o \
			-name '.cache' -o \
			-name '.phpunit.cache' -o \
			-name 'playwright-report' -o \
			-name 'test-results' -o \
			-name '*.md' -o \
			-name '*.map' -o \
			-name '*.log' -o \
			-name '*.sql' -o \
			-name '*.bak' -o \
			-name '*.orig' -o \
			-name '*.swp' -o \
			-name '*.swo' -o \
			-name '*~' -o \
			-name '*.local' -o \
			-name '.env.*' \
		\) -prune -exec rm -rf {} +
}

verify_zip_readme_txt() {
	local z="${OUT_ZIP}"
	local readme_relpath="${ZIP_PREFIX}/readme.txt"
	local found_count
	found_count="$(unzip -Z1 "${z}" 2>/dev/null | grep -Fxc "${readme_relpath}" || true)"
	if [[ "${found_count}" -ne 1 ]]; then
		echo "Error: ${readme_relpath} must appear exactly once in the zip (WordPress.org requires lowercase readme.txt)." >&2
		exit 1
	fi
}

VERSION="$(read_version)"
DEFAULT_OUT="${DIST_DIR}/${ZIP_FILE_BASE}-${VERSION}.zip"
OUT_ZIP="${DEFAULT_OUT}"

while [[ "${1:-}" == -* ]]; do
	case "${1:-}" in
		-o | --output)
			OUT_ZIP="${2:?--output requires a path}"
			shift 2
			;;
		-h | --help)
			echo "Usage: $0 [-o|--output PATH]"
			echo "Default output: DIST/landtech-extras-for-elementor-<version>.zip (version from landtech-extras.php)."
			echo "Env: LANDTECH_EXTRAS_ZIP_FILE_BASENAME, LANDTECH_EXTRAS_ZIP_INNER_FOLDER, LANDTECH_EXTRAS_ZIP_OUT_DIR,"
			echo "    LANDTECH_EXTRAS_ZIP_FAIL_ON_STALE_MIN=1 (optional), LANDTECH_EXTRAS_ZIP_ALLOW_STALE_MIN=1"
			exit 0
			;;
		*)
			echo "Unknown option: $1" >&2
			exit 1
			;;
	esac
done

OUT_DIR="$(dirname "${OUT_ZIP}")"
mkdir -p "${OUT_DIR}"

cleanup() {
	if [[ -d "${TEMP_DIR}" ]]; then
		rm -rf "${TEMP_DIR}"
	fi
}
trap cleanup EXIT

if ! command -v rsync >/dev/null 2>&1; then
	echo "Error: rsync is required." >&2
	exit 1
fi
if ! command -v zip >/dev/null 2>&1; then
	echo "Error: zip not found." >&2
	exit 1
fi
if ! command -v unzip >/dev/null 2>&1; then
	echo "Error: unzip is required (post-build validation)." >&2
	exit 1
fi

mkdir -p "${TEMP_PLUGIN}"

rsync -a \
	--exclude='.zip-pack-*' \
	--exclude='DIST/' \
	--exclude='.git/' \
	--exclude='.github/' \
	--exclude='.gitattributes' \
	--exclude='.gitignore' \
	--exclude='.cursorrules' \
	--exclude='.cursor/' \
	--exclude='.idea/' \
	--exclude='.vscode/' \
	--exclude='.wp-env.json' \
	--exclude='.wp-env.override.json' \
	--exclude='.wp-env/' \
	--exclude='.env' \
	--exclude='.env.*' \
	--exclude='*.local' \
	--exclude='.npmrc' \
	--exclude='.nvmrc' \
	--exclude='.node-version' \
	--exclude='auth.json' \
	--exclude='*.log' \
	--exclude='*.map' \
	--exclude='*.sql' \
	--exclude='*.bak' \
	--exclude='*.orig' \
	--exclude='*.swp' \
	--exclude='*.swo' \
	--exclude='*~' \
	--exclude='*.md' \
	--exclude='.DS_Store' \
	--exclude='Thumbs.db' \
	--exclude='.editorconfig' \
	--exclude='phpstan.neon' \
	--exclude='phpstan.neon.dist' \
	--exclude='.phpcs.cache' \
	--exclude='coverage/' \
	--exclude='.cache/' \
	--exclude='.phpunit.cache/' \
	--exclude='playwright-report/' \
	--exclude='test-results/' \
	--exclude='Dockerfile' \
	--exclude='docker-compose.yml' \
	--exclude='docker-compose.yaml' \
	--exclude='.plugin-check/' \
	--exclude='.distignore' \
	--exclude='.release' \
	--exclude='assets/blueprints/.htaccess' \
	--exclude='e2e/' \
	--exclude='node_modules/' \
	--exclude='vendor/' \
	--exclude='assets/src/' \
	--exclude='assets/blog/' \
	--exclude='tests/' \
	--exclude='*.zip' \
	--exclude='*.sh' \
	--exclude='phpcs.xml' \
	--exclude='phpcs.xml.dist' \
	--exclude='phpcs.security.xml' \
	--exclude='phpunit.xml' \
	--exclude='phpunit.xml.dist' \
	--exclude='.phpunit.result.cache' \
	--exclude='composer.json' \
	--exclude='composer.lock' \
	--exclude='package.json' \
	--exclude='package-lock.json' \
	--exclude='yarn.lock' \
	--exclude='pnpm-lock.yaml' \
	--exclude='.lmfwc-credentials.local' \
	--exclude='.landtech-shared-secret.local' \
	--exclude='lmfwc-credentials.local.example' \
	--exclude='scripts/' \
	--exclude='wordpress-org-assets/' \
	"${SCRIPT_DIR}/" "${TEMP_PLUGIN}/"
prune_non_distribution_files "${TEMP_PLUGIN}"

verify_pack_artifacts

ZIP_PREFIX="${PLUGIN_SLUG}"
declare -a JUNK_EXCLUDES=()
while IFS= read -r -d '' path; do
	rel="${path#"${TEMP_DIR}/"}"
	JUNK_EXCLUDES+=( -x "$rel" )
done < <(find "${TEMP_PLUGIN}" \( \
	-name '.DS_Store' \
	-o -name 'Thumbs.db' \
	-o -name '.localized' \
	-o -path '*/.AppleDouble/*' \
\) -print0 2>/dev/null)

if [[ -d "${TEMP_PLUGIN}/__MACOSX" ]]; then
	JUNK_EXCLUDES+=( -x "${ZIP_PREFIX}/__MACOSX/*" )
fi

junk_count=$(( ${#JUNK_EXCLUDES[@]} / 2 ))
echo "Building plugin zip into: ${DIST_DIR}/"
echo "Creating: ${OUT_ZIP}"
echo " Root folder in archive: ${ZIP_PREFIX}/ (no version suffix in extracted path)"
echo " Version from header: ${VERSION}"
if [[ "${junk_count}" -gt 0 ]]; then
	echo " Excluding ${junk_count} Finder/Explorer junk path(s)."
fi

# zip -r updates existing archives without removing deleted paths; always start fresh.
rm -f "${OUT_ZIP}"

ZIP_QUIET_FLAG=()
if [[ "${LANDTECH_EXTRAS_ZIP_QUIET:-1}" != "0" ]]; then
	ZIP_QUIET_FLAG=( -q )
fi

# "${arr[@]}" is unbound under `set -u` when the array is empty (Bash 3 / macOS).
( cd "${TEMP_DIR}" && zip ${ZIP_QUIET_FLAG[@]+"${ZIP_QUIET_FLAG[@]}"} -r "${OUT_ZIP}" "${ZIP_PREFIX}" \
	"${JUNK_EXCLUDES[@]}" \
	-x "${ZIP_PREFIX}/.cursorrules" \
	-x "${ZIP_PREFIX}/.cursor/*" \
	-x "${ZIP_PREFIX}/.git/*" \
	-x "${ZIP_PREFIX}/.git" \
	-x "${ZIP_PREFIX}/.github/*" \
	-x "${ZIP_PREFIX}/.wp-env.json" \
	-x "${ZIP_PREFIX}/.wp-env.override.json" \
	-x "${ZIP_PREFIX}/.wp-env/*" \
	-x "${ZIP_PREFIX}/.env" \
	-x "${ZIP_PREFIX}/.env.*" \
	-x "${ZIP_PREFIX}/.npmrc" \
	-x "${ZIP_PREFIX}/*.local" \
	-x "${ZIP_PREFIX}/*.map" \
	-x "${ZIP_PREFIX}/*.log" \
	-x "${ZIP_PREFIX}/e2e/*" \
	-x "${ZIP_PREFIX}/DIST/*" \
	-x "${ZIP_PREFIX}/DIST" \
	-x "${ZIP_PREFIX}/assets/blog/*" \
	-x "${ZIP_PREFIX}/assets/blog" \
	-x "${ZIP_PREFIX}/wordpress-org-assets/*" \
	-x "${ZIP_PREFIX}/wordpress-org-assets" \
	-x "${ZIP_PREFIX}/.plugin-check/*" \
	-x "${ZIP_PREFIX}/.plugin-check" \
	-x "${ZIP_PREFIX}/node_modules/*" \
	-x "${ZIP_PREFIX}/vendor/*" \
	-x "${ZIP_PREFIX}/assets/src/*" \
	-x "${ZIP_PREFIX}/tests/*" \
	-x "${ZIP_PREFIX}/phpunit.xml" \
	-x "${ZIP_PREFIX}/phpunit.xml.dist" \
	-x "${ZIP_PREFIX}/.phpunit.result.cache" \
	-x "${ZIP_PREFIX}/phpcs.xml" \
	-x "${ZIP_PREFIX}/phpcs.xml.dist" \
	-x "${ZIP_PREFIX}/phpcs.security.xml" \
	-x "${ZIP_PREFIX}/.deploy-trigger" \
	-x "${ZIP_PREFIX}/.deploy-test" \
	-x "${ZIP_PREFIX}/scripts/*" \
	-x "${ZIP_PREFIX}/*.md" \
	-x "${ZIP_PREFIX}/admin/*.md" \
	-x "${ZIP_PREFIX}/includes/*.md" \
	-x "${ZIP_PREFIX}/modules/*.md" \
	-x "${ZIP_PREFIX}/composer.json" \
	-x "${ZIP_PREFIX}/composer.lock" \
	-x "${ZIP_PREFIX}/package.json" \
	-x "${ZIP_PREFIX}/package-lock.json" \
	-x "${ZIP_PREFIX}/yarn.lock" \
	-x "${ZIP_PREFIX}/pnpm-lock.yaml" \
	-x "${ZIP_PREFIX}/lmfwc-credentials.local.example" \
	-x "${ZIP_PREFIX}/.gitignore" \
	-x "${ZIP_PREFIX}/.distignore" \
	-x "${ZIP_PREFIX}/.release" \
	-x "${ZIP_PREFIX}/assets/blueprints/.htaccess" \
	-x "${ZIP_PREFIX}/create-plugin-zip.sh" \
	-x "${ZIP_PREFIX}/scripts/rebrand-to-landtech.py" \
	-x "${ZIP_PREFIX}/*.sh" \
)

verify_zip_output
verify_zip_forbidden_paths
verify_zip_readme_txt

echo "Done. Upload via Plugins → Add New → Upload Plugin:"
ls -lh "${OUT_ZIP}"
