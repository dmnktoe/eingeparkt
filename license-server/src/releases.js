const TTL = 300000;

let cached = null;

const headers = ( env, accept ) => ( {
	Accept: accept,
	'User-Agent': 'eingeparkt-license-server',
	...( env.GITHUB_TOKEN ? { Authorization: 'Bearer ' + env.GITHUB_TOKEN } : {} ),
} );

export async function latest( env ) {
	const url = ( env.GITHUB_API || 'https://api.github.com' ) + '/repos/' + env.GITHUB_REPO + '/releases/latest';

	if ( cached && cached.url === url && cached.until > Date.now() ) {
		return cached.release;
	}

	const response = await fetch( url, { headers: headers( env, 'application/vnd.github+json' ) } );

	if ( ! response.ok ) {
		throw new Error( 'GitHub answered with HTTP ' + response.status );
	}

	const release = await response.json();
	cached        = { url, release, until: Date.now() + TTL };

	return release;
}

const zip = ( release ) => ( release.assets || [] ).find( ( asset ) => /^eingeparkt.*\.zip$/i.test( asset.name ) );

export function describeRelease( release, download ) {
	const asset = zip( release );

	return {
		tag_name: release.tag_name,
		draft: release.draft,
		prerelease: release.prerelease,
		published_at: release.published_at,
		body: release.body,
		assets: asset && download ? [ { name: asset.name, browser_download_url: download } ] : [],
	};
}

export async function downloadUrl( env ) {
	const asset = zip( await latest( env ) );
	if ( ! asset ) {
		throw new Error( 'The release has no ZIP' );
	}

	const response = await fetch( asset.url, { headers: headers( env, 'application/octet-stream' ), redirect: 'manual' } );
	const location = response.headers.get( 'Location' );

	if ( ! location ) {
		throw new Error( 'GitHub did not hand out the ZIP, HTTP ' + response.status );
	}

	return location;
}
