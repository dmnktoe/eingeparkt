# Enquiries

[← README](../README.md)

<picture>
<source media="(max-width: 600px) and (prefers-color-scheme: dark)" srcset="screenshots/enquiries-phone-dark.jpg">
<source media="(max-width: 600px)" srcset="screenshots/enquiries-phone.jpg">
<source media="(prefers-color-scheme: dark)" srcset="screenshots/enquiries-dark.jpg">
<img src="screenshots/enquiries.jpg" alt="The enquiry form with its unnoticed spam check, and the stored enquiries (illustration)" width="860">
</picture>

- [The form](#the-form)
- [Status and replies](#status-and-replies)
- [Spam](#spam)
- [Settings](#settings)
- [Contact Form 7](#contact-form-7)
- [Mail delivery](#mail-delivery)

## The form

Every vehicle page has an enquiry form. The dealer gets an e-mail with the
message and the vehicle: title, listing number, price and link. Replying to it
answers the visitor directly.

Every enquiry is also saved under *Vehicles → Enquiries*, so none is lost if an
e-mail does not arrive.

To place the form elsewhere:

```text
[vehicle-enquiry]
[vehicle-enquiry vehicle="123" heading="Ask us about this car"]
```

## Status and replies

An enquiry is **new** until you mark it as answered. The menu shows how many are
open. **Reply by e-mail** opens your mail program with the address, subject and
quoted message filled in.

If an e-mail could not be sent, a notice tells you, and the view *Not delivered*
lists those enquiries.

The WordPress privacy tools (*Tools → Export / Erase Personal Data*) include
enquiries.

## Spam

The form keeps spam out without a captcha:

- **Bots** are stopped by a hidden field, a minimum time, a limit of five
  enquiries per visitor per hour, and a small calculation the browser does in the
  background ([ALTCHA](https://altcha.org/) format). Nothing is loaded from other
  services and no cookie is set. The form needs JavaScript for this.
- **Advertising** is recognised by typical words such as `seo` or `backlinks`, by
  three or more links, or by a blocked sender.

Advertising is saved as **spam**, not e-mailed, and deleted after 30 days. The
sender sees the usual thank-you message.

**Mark as spam** also blocks the sender: the whole domain for a company, only the
address for providers such as gmail.com or web.de. **Not spam** takes that back,
but the enquiry is not e-mailed afterwards.

For developers, `wmds_spam_words` changes the word list and `wmds_enquiry_spam`
has the final say. See [Hooks](hooks.md).

## Settings

*Vehicles → Overview & settings → Enquiry form*:

| Setting | |
|---|---|
| Enquiry form | on every vehicle page, or only where you place `[vehicle-enquiry]` |
| Send to | one or more addresses; if empty, the site administrator |
| Also to the seller | a copy to the address given for the vehicle at mobile.de |
| Confirmation | send the visitor a copy of their message |
| Keep a record | save enquiries in WordPress |
| Privacy notice | the text next to a checkbox the visitor has to tick; if empty, there is no checkbox |
| Proof of work | the calculation against bots; on by default |
| Spam words | your own words, one per line |
| Blocked senders | addresses and `@domains`, one per line |

## Contact Form 7

If you already use Contact Form 7, you can switch the built-in form off. Put
these tags into the **mail template** of your form. The form itself needs no
extra field:

| Mail tag | Value |
|---|---|
| `[_wmds_vehicle_title]` | the title |
| `[_wmds_vehicle_url]` | the address of the vehicle page |
| `[_wmds_vehicle_listing]` | the listing number |
| `[_wmds_vehicle_price]` | the price |
| `[_wmds_vehicle_make]`, `[_wmds_vehicle_model]` | make and model |
| `[_wmds_vehicle_year]`, `[_wmds_vehicle_mileage]` | first registration, mileage |
| `[_wmds_vehicle_fuel]`, `[_wmds_vehicle_gearbox]` | fuel, transmission |
| `[_wmds_vehicle_seller]`, `[_wmds_vehicle_seller_email]`, `[_wmds_vehicle_seller_phone]` | the seller named at mobile.de |
| `[_wmds_vehicle_id]` | the post ID |

To send a value along as a form field, use a form tag:

```text
[wmds_vehicle vehicle field:price]
```

Forms sent from a vehicle page are also saved under *Vehicles → Enquiries*. Forms
on other pages are left alone. Under *Add to pages* you can also have the seller
receive a copy.

## Mail delivery

WordPress often sends mail in a way that other mail servers reject. Install an
SMTP plugin, for example WP Mail SMTP, FluentSMTP or Post SMTP, and set it up with
your mailbox.

The *Enquiry form* tab shows which mail plugin is active and the last error, if there
was one. **Send a test mail** sends a message to every address the plugin writes
to. Check that it arrives.
