#!/usr/bin/env bash

set -euo pipefail

plugin_slug="od-udemy-links"
release_version="${1:-}"
source_ref="${2:-HEAD}"
project_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
output_dir="${project_root}/build"
archive_path="${output_dir}/${plugin_slug}.zip"
temporary_dir="$(mktemp -d "${TMPDIR:-/tmp}/${plugin_slug}.XXXXXX")"
source_dir="${temporary_dir}/source"
package_dir="${temporary_dir}/${plugin_slug}"

cleanup() {
	rm -rf "${temporary_dir}"
}
trap cleanup EXIT

mkdir -p "${source_dir}" "${package_dir}" "${output_dir}"

git -C "${project_root}" archive --format=tar "${source_ref}" | tar -xf - -C "${source_dir}"

plugin_version="$(
	sed -n 's/^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*//p' "${source_dir}/${plugin_slug}.php" |
		head -n 1 |
		tr -d '\r'
)"

if [[ -z "${plugin_version}" ]]; then
	echo "Could not determine the plugin version." >&2
	exit 1
fi

if [[ -n "${release_version}" && "${release_version#v}" != "${plugin_version}" ]]; then
	echo "Release tag ${release_version} does not match plugin version ${plugin_version}." >&2
	exit 1
fi

composer install \
	--working-dir="${source_dir}" \
	--no-dev \
	--prefer-dist \
	--no-interaction \
	--no-progress \
	--optimize-autoloader

rsync -a --exclude-from="${source_dir}/.distignore" "${source_dir}/" "${package_dir}/"

if [[ ! -f "${package_dir}/${plugin_slug}.php" || ! -f "${package_dir}/vendor/autoload.php" ]]; then
	echo "The package is missing the plugin entry file or Composer autoloader." >&2
	exit 1
fi

rm -f "${archive_path}"
(
	cd "${temporary_dir}"
	zip -qr "${archive_path}" "${plugin_slug}"
)

echo "Created ${archive_path} (version ${plugin_version})."
