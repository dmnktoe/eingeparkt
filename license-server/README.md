# Licence server

Sells licences for eingeparkt through Stripe, makes the keys and hands out
updates. A Cloudflare Worker with a D1 database and no dependencies.

```
Buy page ──► Stripe Checkout ──► webhook ──► licence + key ──► success page, mail
                                                │
WordPress ──► /v1/activate, /v1/update ─────────┘──► ZIP from the GitHub release
```

| Address | Does |
|---|---|
| `GET /buy`, `POST /checkout` | plans and prices from Stripe, then on to Stripe Checkout |
| `GET /success` | shows the key after the payment |
| `POST /webhook` | events from Stripe |
| `POST /v1/activate`, `/v1/deactivate` | puts a site on a key, takes it off |
| `GET /v1/update` | the newest version; with a valid key also a download link for 24 hours |
| `GET /v1/download/…` | checks the licence again and forwards to the ZIP |
| `POST /v1/portal` | a link to the Stripe customer portal |

## Trying it out

Needs Node 22.13 or newer, no accounts:

```sh
npm test
npm run demo    # http://localhost:8787/buy with a pretend Stripe
```

To connect a local WordPress, add to its `wp-config.php`:

```php
define( 'WMDS_LICENSE_SERVER', 'http://localhost:8787' );
```

## Going live

Do all of it in a Stripe sandbox first.

1. **Stripe products.** One product per plan with a yearly price. Each price needs
   a lookup key (`eingeparkt_single`, `eingeparkt_agency`, see `PLANS` in
   `wrangler.toml`) and the metadata `sites` with the number of sites.
2. **Stripe customer portal.** Switch it on, with cancellation at the end of the
   period.
3. **Stripe key.** A restricted key: write for Checkout Sessions, Subscriptions
   and Customer portal; read for Prices, Products and Customers.
4. **Database.** `npx wrangler d1 create eingeparkt-license`, put the ID into
   `wrangler.toml`, then `npx wrangler d1 migrations apply eingeparkt-license --remote`.
5. **Secrets**, each with `npx wrangler secret put NAME`:

   | Name | |
   |---|---|
   | `STRIPE_SECRET_KEY` | the restricted key |
   | `STRIPE_WEBHOOK_SECRET` | from step 7 |
   | `LICENSE_SECRET` | `openssl rand -hex 32`; keep a copy, changing it invalidates every key |
   | `GITHUB_TOKEN` | read access to the releases; required once the repository is private |
   | `BREVO_API_KEY` | optional: sends the key by mail, together with `MAIL_FROM` |

6. **Deploy.** `npx wrangler deploy`, then connect the domain
   `license.yl33ly.dev`, the address built into the plugin.
7. **Webhook** in Stripe to `https://license.yl33ly.dev/webhook`, snapshot
   payload, events `checkout.session.completed`,
   `checkout.session.async_payment_succeeded`, `customer.subscription.updated`,
   `customer.subscription.deleted`.
8. **Tax.** Set up Stripe Tax, then `AUTOMATIC_TAX = "true"`.
9. **Terms.** Enter them in the Stripe settings, then set `TERMS_URL`; Checkout
   asks for consent from then on.

Refunding a payment does not end a licence. Cancel the subscription as well.

A customer who has lost the key: it is in the metadata of the subscription in
Stripe, as `license_key`.
