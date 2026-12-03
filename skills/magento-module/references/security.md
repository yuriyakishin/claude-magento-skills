# Security checklist

Go through it when reviewing or auditing any module, and when writing code — for the parts that
touch login, accounts, money, tokens, files or anonymous endpoints.
Every item is a question "how do I break this?", not "is function X present here?".

## 1. How to think

- **Look from both sides.** Not only "who is logging in now and what did they prove", but also "who created
  what we are letting them into". Example: the provider confirmed the email of the person logging in — but an account
  with that email could have been registered in advance by an attacker with a password.
- **For every check — a step-by-step attack scenario.** The attacker does 1, 2, 3 → what they
  get. If you cannot come up with a scenario — check again rather than assume there is none.
- **When fixing a reported vulnerability, look for the whole class, not the single case.** Go through all paths that
  lead to the same result (linking, creation, email change, manual forms) and close the root cause.
- **Magento defaults are what most stores run.** Protection that works only when an option is enabled
  (e.g. "Require Emails Confirmation" is off by default) does not protect.
- **Convenience is not an argument against security.** If a safe path already exists (logging in with a password
  and linking in the account area), an automatic "convenient" path is not needed.

## 2. Accounts, login, linking external accounts

- An external account (social network, SSO, marketplace) is linked to an email **only when ownership of the email
  is proven**: confirmation by a trusted provider or a one-time link sent to that email.
- **Never link automatically to an existing account by email.** The user logs in their usual way
  and links from the account area.
- Trust an "email verified" flag from a provider/library only after checking how
  the adapter actually sets it (some always set it). Trust is an explicit list, default "no".
- A manually entered email = an unverified email. No linking to an existing account, no instant creation.
- After login — `loginById()`/`setCustomerDataAsLoggedIn()` (they regenerate the session id); custom
  login code without regenerating the session id is session fixation.
- Open redirect: check the return URL against your own host (`HostChecker`).

## 3. One-time links and tokens

- Token: `random_bytes(32)`, the DB stores **only the hash** (sha256), a unique index, a lifetime,
  format check before the DB query.
- One-time use atomically: delete the row and check "exactly one deleted" (`affected rows === 1`).
- **GET only shows a button; the action is a POST with a form key.** Mail scanners (Outlook Safe
  Links etc.) open links from emails on their own.
- **The link works only in the browser that requested it** (the session records who asked).
  Otherwise the email owner "approves" someone else's request, and the requester gets into the created account.
  The text "if it wasn't you, close this page" is not protection: the attacker chooses the profile name.
- Check "same browser" **before** spending the token — so an accidental open does not burn the link.
- Do not leave the token in the address bar: GET puts it into the session and redirects to a clean URL
  (as `Customer\Controller\Account\CreatePassword` does). Otherwise analytics and the Referer carry it away.
- Pages with tokens — `cacheable="false"`, otherwise the FPC serves someone else's page.
- Clean up expired records with cron: they contain personal data.
- A link works only in the website where it was requested (customers are bound to a website).

## 4. Limits and emails

- **A limit must not let someone else's request silence yours.** Throttle by the requester
  (account/session), and put a separate cap per recipient with an explicit error, not a silent skip.
- If sending the email failed — roll back the created record, otherwise a retry hits the limit
  and the user is told "email sent" when it was not.
- Sending emails: `TransportBuilder` + `StateInterface::suspend()/resume()` around it, as in core.
- Messages should not needlessly reveal whether an account exists (unless core already
  reveals it on the same page).

## 5. Endpoints and access

- Every controller: GET changes nothing; POST — `HttpPostActionInterface` (form key
  is checked by core); do not disable CSRF via `CsrfAwareActionInterface` without a reason.
- Admin: `ADMIN_RESOURCE` on every controller, ACL in `acl.xml`, config section with `<resource>`.
- Anonymous endpoints (storefront, REST `anonymous`, GraphQL without auth): what can be
  enumerated, what can be flooded, which data of other customers can be fetched by id.
- Web API: `self`/resource in `webapi.xml`; the customer id comes from the token, not from the request.
- An action on someone else's object by id (order, address, link) — check that the object belongs
  to the current customer.

## 6. Data and output

- SQL only through bind/`quoteInto`; concatenation — only of a value cast with `(int)`.
- In `.phtml` everything goes through `$escaper` (`escapeHtml`/`escapeHtmlAttr`/`escapeUrl`/`escapeJs`).
- Secrets — `obscure` + `Backend\Encrypted`; logs contain no secrets, no tokens,
  no personal data beyond what is necessary.
- File uploads: an extension allow-list, a generated name, a non-executable directory.
- `unserialize()` on external data — never; only `Json`.

## 7. Before a release with a security fix

- Review by a separate agent with the explicit task "find an attack path", then `/security-review`
  from the module folder.
- README/CHANGELOG: which versions are affected (all of them, including a previous "fix" if it was incomplete),
  what those who installed them should check (a query against the table), that the fix does not remove what was already created.
- Changes to public methods — in the release notes.
- Ask the researcher to verify the release **before** the disclosure date.
