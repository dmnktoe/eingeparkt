export async function sendKey( env, license, key, origin ) {
	if ( ! env.BREVO_API_KEY || ! env.MAIL_FROM || ! license.email ) {
		return;
	}

	const response = await fetch( ( env.BREVO_API || 'https://api.brevo.com' ) + '/v3/smtp/email', {
		method: 'POST',
		headers: { 'api-key': env.BREVO_API_KEY, 'Content-Type': 'application/json' },
		body: JSON.stringify( {
			sender: { name: 'eingeparkt', email: env.MAIL_FROM },
			to: [ { email: license.email } ],
			subject: 'Your eingeparkt licence key',
			textContent: [
				'Thank you for your purchase.',
				'',
				'Your licence key: ' + key,
				'Plan: ' + license.plan + ', ' + ( 1 === license.sites ? '1 site' : license.sites + ' sites' ),
				'',
				'In WordPress, go to Vehicles > Sync Settings > Licence, paste the key and click Activate.',
				'From then on, new versions arrive like the updates of any other plugin.',
				'',
				'Invoices and cancellation: the Manage subscription button on the same screen.',
				'',
				origin,
			].join( '\n' ),
		} ),
	} );

	if ( ! response.ok ) {
		throw new Error( 'The mail was refused with HTTP ' + response.status );
	}
}
