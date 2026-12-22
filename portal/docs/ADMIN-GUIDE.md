# ESPHO portal: administrator guide

For staff. What you see depends on your role; the **Staff manual** inside the admin area (`/admin/manual`) has the same guidance as step-by-step pages that staff with support access can edit under **Help centre**.

## Roles at a glance

| Role | Main work |
|---|---|
| Super admin | Everything, including roles and permissions. |
| Society admin | Settings, fees, roles, templates, reports, support, menus and themes. |
| Membership officer | Applications, members, categories, event registrations. |
| Finance officer / approver | Invoices, payments, transfers, waivers, refunds (approver signs off independently). |
| Content editor | Drafts pages, news, events, resources and gallery. |
| Publisher | Reviews, publishes, schedules and unpublishes content. |
| System admin | Health, optimisation, security and sessions. |

Roles and their permissions are edited under **Society → Roles & permissions**.

## Your dashboard

The staff dashboard is tailored to your permissions: a **to-do list** (applications to review, transfers to verify, content in review, open support tickets…), **quick actions**, and tiles for membership, finance, content, website visitors, support, events and security. Charts switch between 6 and 12 months; hover a bar for its value. Press **Customise** to hide or reorder tiles.

## Website content (create, view, edit, delete)

**Website → Pages / News / Events / Resources / Leadership / Gallery / Media / Partners.** Each list has **View**, **Edit** and **Delete**.

The **rich-text editor** has: paragraph/heading styles, font and size, bold, italic, underline, strike, text colour and highlight, bullet and numbered lists, indent, alignment, links, images (upload or address), tables, a divider, clear formatting, undo/redo. Use **Preview** to see the result and **HTML** for fine edits. Everything is cleaned on save, so scripts and unsafe code are removed automatically. Never include patient-identifying information.

Content moves through draft → in review → published; set **Publish at** / **Unpublish at** to schedule.

## Themes and homepage layout

**Website → Appearance & themes.**

- **Themes:** 9 complete looks. Press **Preview** to see one on the live site (only you see it), then **Use this theme**.
- **Homepage sections:** tick to show or hide, use the arrows to reorder, and choose a layout per section (for example news as cards, list or magazine; partners as a slider or a grid). **Reset** restores the defaults.

## Menus

**Website → Menus.** Manage the main menu, footer, legal links and member menu. Press **Start editing this menu** once to copy the defaults, then **Add a link**,, edit, reorder (arrows) or delete items. Each item has a label, icon (searchable picker), link (a page, a site section, a smart link such as *Join* or *Pay dues*, or any address), optional parent for dropdowns, and **who sees it**: everyone, visitors only, signed-in members, active members, staff, or selected roles. **Reset to built-in menu** throws away your changes.

## Event registrations

Set an event's **Registration** to *ESPHO registration form*, with optional capacity and closing time. When full, new people join the waiting list. **Website → Event registrations** lists everyone with filters and totals; open a record to view, edit the status (registered, confirmed, waiting list, attended, cancelled), add people manually, delete, or **Export CSV**. Status changes email the person.

## Members (create, view, edit, delete)

**Membership → Members.** **Add member** creates an account (optionally emails a set-password link). Open a member to **Edit**, **Sign out everywhere** or **Delete**. Deleting asks you to type `DELETE`; members with invoices or receipts are anonymised instead so financial records stay intact. Applications, contributions and unused membership categories can also be deleted from their pages.

## Help centre and support

- **Society → Help centre** (support permission): write and edit help pages (category, audience: everyone / members / staff). Members see them at `/help`; staff pages appear in the staff manual.
- **Society → Messages & support:** every contact message and ticket, with reference, topic and priority. Open one to reply (the person is emailed), add an **internal note** that only staff see, change status, or delete.

## Security and sessions

**Society → Security & sessions** shows who is signed in now, on which device and browser, and the approximate location (city/country from the IP address). You can **sign out** any session, or **end all sessions** for a person. **Sign-in history** has successful and failed attempts. People are emailed when their account is used from a new device or location.

Location lookups use the free ipwho.is service (only the IP address is sent; results are cached for 7 days). Set `GEOIP_PROVIDER=none` in `.env` to turn lookups off.

## Daily optimisation

Every night at 03:30 (Addis Ababa) the site runs `php artisan site:optimize`: removes expired sessions, cache entries and reset links; marks dead sessions expired; deletes sign-in history older than 180 days and visitor statistics older than 13 months; removes temporary files and trims oversized logs; shrinks pictures larger than 2000 px; optimises database tables; and rebuilds the configuration, route, view and event caches. The report is on **Society → System health**, where **Run now** starts it immediately. No action is needed from staff.
