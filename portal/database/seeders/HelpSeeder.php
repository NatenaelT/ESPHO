<?php

namespace Database\Seeders;

use App\Models\HelpArticle;
use Illuminate\Database\Seeder;

/**
 * Built-in user manual. Production-safe: pages are only created when missing,
 * so edits made in Admin > Help centre are never overwritten.
 */
class HelpSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;
        foreach (self::articles() as [$slug, $category, $audience, $title, $summary, $body]) {
            HelpArticle::firstOrCreate(['slug' => $slug], [
                'category' => $category, 'audience' => $audience, 'title' => $title,
                'summary' => $summary, 'body' => trim($body), 'sort_order' => $order += 10, 'is_published' => true,
            ]);
        }
    }

    public static function articles(): array
    {
        return [
            // ---------------- Getting started ----------------
            ['welcome-to-the-portal', 'getting-started', 'everyone', 'What can I do on the ESPHO portal?', 'Join the society, pay dues, get your card and certificate, share research, register for events and get help, all in one place.', <<<'MD'
The portal is the society's website and members' area in one. It works on phones, tablets and computers, and it stays quick on slow mobile data.

**Without an account you can:**

- read news, events, guidelines and the knowledge hub,
- see the leadership, programs and gallery,
- register for events that accept online registration,
- ask for help with **Contact support**.

**With an account you can also:**

1. apply for membership and follow the decision,
2. pay dues online with telebirr, CBE Birr or card, or by bank transfer,
3. download receipts, your membership card and your certificate,
4. share your publications, research and grants in the knowledge hub,
5. choose which notifications you get, by email, in the portal or on Telegram,
6. see and sign out the devices that use your account.

On a phone, the bar at the bottom of the screen takes you to **Home**, the **Hub**, **Events**, **Help** and your **Account** in one tap.
MD],
            ['create-an-account', 'getting-started', 'everyone', 'How do I create an account?', 'Choose Join, enter your name, email and a password, then confirm your email address.', <<<'MD'
1. Select **Join** at the top of any page.
2. Enter your full name, your email address and a password of at least 8 characters. Use the eye button to check what you typed.
3. Select **Create account**.
4. Open the email we send you and select **Verify email address**. The link works once.
5. You are now signed in. Your dashboard shows the next step.

**Didn't get the email?** Check your spam or promotions folder, then use **Resend verification email** on the page you see after signing in.
MD],
            ['portal-tour', 'getting-started', 'members', 'A quick tour of your dashboard', 'Your dashboard shows what needs doing first, then your membership, payments and shortcuts.', <<<'MD'
Your dashboard is built for busy days: the most urgent thing is always at the top.

- **Next step** tells you what to do now, for example finish your application or pay an invoice.
- **Membership** shows your level, your member number and when it expires.
- **Shortcuts** open your card, certificate, invoices and research in one tap.
- **Latest from ESPHO** lists new news, events and guidelines.

**Make it yours:** select **Customise** on the dashboard to hide tiles you don't use or move the ones you use most to the top. Your choice is saved to your account, so it follows you to any device.
MD],

            // ---------------- Membership ----------------
            ['how-to-join-espho', 'membership', 'everyone', 'How do I join ESPHO?', 'Create an account, fill in the application (about ten minutes), submit it, then pay the invoice once it is approved.', <<<'MD'
1. **Create an account** and verify your email address.
2. Open **Account › Application**.
3. Choose who you are: a **professional**, an **organization** or a **supporter**. Then choose your membership category. Each category lists who can join and its benefits.
4. Fill in your details. Your progress is saved as you go, so you can stop and come back.
5. Upload any documents your category asks for, such as a licence or ID. Photos taken with your phone are fine.
6. Select **Submit application**.

The membership officer reviews it. You get an email and a portal notification with the decision. If they need a correction, the message says exactly what to change. Once approved, an invoice appears under **Invoices & receipts**. Your membership starts when the payment is confirmed.
MD],
            ['membership-categories', 'membership', 'everyone', 'Which membership category is right for me?', 'Professionals, organizations and supporters each have their own categories, fees and benefits.', <<<'MD'
Open **Membership › Membership categories** to compare them side by side.

- **Professionals**: doctors, nurses and other health professionals and trainees who care for children with blood disorders and cancer.
- **Organizations**: hospitals, universities, NGOs, government bodies and companies that support the mission.
- **Supporters**: parents, survivors, volunteers and anyone who wants to help.

Each category shows **who can join**, the **benefits** and the **annual fee**. If you are not sure, apply for the one that fits best: the membership officer can move you to the right level and tells you if they do.
MD],
            ['application-status', 'membership', 'members', 'Where is my application, and what do the statuses mean?', 'Draft, submitted, needs correction, approved or rejected. Your dashboard always shows the current one.', <<<'MD'
| Status | What it means | What you do |
|---|---|---|
| Draft | Not sent yet | Finish it and select Submit |
| Submitted | Waiting for review | Nothing, we will notify you |
| Needs correction | The officer asked for a change | Read the note, update, submit again |
| Approved | Accepted, invoice issued | Pay the invoice |
| Rejected | Not accepted | Read the reason, contact us if unclear |

You get an email and a notification each time the status changes.
MD],
            ['renew-membership', 'membership', 'members', 'How do I renew my membership?', 'We remind you before it expires. Pay the renewal invoice and the new period starts from your current end date.', <<<'MD'
1. We send reminders before your membership ends, by email and in the portal.
2. Open **Account › Invoices & receipts**, or select **Renew** on your dashboard.
3. Pay the renewal invoice online or by bank transfer.

Renewing early never loses you time: the new period starts from your current end date. If your membership has already expired, renewing restores member access as soon as the payment is confirmed.
MD],

            // ---------------- Payments ----------------
            ['pay-membership-dues', 'payments', 'everyone', 'How do I pay my membership dues?', 'Open your invoice and pay online with telebirr, CBE Birr or card, or upload proof of a bank transfer.', <<<'MD'
1. Sign in and open **Account › Invoices & receipts**.
2. Open the invoice and select **Pay online**.
3. You are taken to Chapa, the secure payment page. Choose **telebirr**, **CBE Birr**, another mobile wallet or a **card**, and follow the steps there.
4. When the payment finishes you come back to the portal. Your receipt is ready straight away.

**Paying by bank transfer?** Transfer the exact amount to the account shown on the invoice, then fill in **Pay by bank transfer** on the invoice page, upload a photo or PDF of the slip and select **Submit transfer for verification**. Finance checks it, usually within two working days, and then issues your receipt.

The society never asks for your card PIN, CVV or one-time code by email, phone or Telegram.
MD],
            ['payment-not-showing', 'payments', 'members', 'I paid but my invoice still says unpaid', 'Most online payments confirm within minutes. If it is still unpaid after an hour, contact support with your reference.', <<<'MD'
- **Online payments** usually confirm within a minute. Refresh the invoice page.
- If it still shows unpaid, wait up to an hour: the portal checks with Chapa again automatically.
- **Bank transfers** are checked by finance, normally within two working days.

Still unpaid? Open **Contact support**, choose **Payments, invoices and receipts**, and include the invoice number and the payment reference or a screenshot. Please don't pay a second time.
MD],
            ['download-receipt-card-certificate', 'payments', 'members', 'Where do I find my receipt, membership card and certificate?', 'Receipts are under Invoices & receipts. The card and certificate are on your dashboard once your membership is active.', <<<'MD'
- **Receipts:** Account › Invoices & receipts › open a paid invoice › **Receipt**. Print it or save it as PDF.
- **Membership card:** Dashboard › **Card**. It has a QR code anyone can scan to check that you are a member in good standing.
- **Certificate:** Dashboard › **Certificate**. Use your browser's Print button and choose "Save as PDF".

The card and certificate appear once your membership is active.
MD],
            ['refunds', 'payments', 'everyone', 'Can I get a refund?', 'Refunds follow the society\'s payments and refunds policy and need finance approval.', <<<'MD'
Read the **Payments & refunds** policy linked at the bottom of every page. To ask for a refund, open **Contact support**, choose **Payments, invoices and receipts** and give the receipt number and the reason. Finance prepares the refund and a second person approves it, so every refund is checked twice.
MD],

            // ---------------- Account & security ----------------
            ['cant-sign-in', 'account', 'everyone', 'I can\'t sign in', 'Check the email address, use the eye button to check your password, or reset it with Forgot password.', <<<'MD'
1. Make sure you use the **same email** you registered with.
2. Use the **eye button** in the password box to see what you typed. Check Caps Lock.
3. Select **Forgot password?**, enter your email and follow the link we send you. It expires after 60 minutes.
4. Still stuck? After five wrong tries, sign-in pauses for a minute. Wait, then try again.

If your account was suspended, the sign-in page says so. Contact support and we will help.
MD],
            ['change-password-profile', 'account', 'members', 'How do I change my password or profile details?', 'Account › Profile lets you update your details and your password.', <<<'MD'
1. Open **Account › Profile**.
2. Update your phone, workplace, specialty or photo and select **Save**.
3. To change your password, fill in **Current password** and the new one, then save.

Changes to professional details such as your licence number may need the membership officer to verify them again. You will see a note when that is the case.
MD],
            ['devices-and-sign-ins', 'account', 'members', 'How do I see and sign out devices that use my account?', 'Account › Devices & sign-ins lists every signed-in device with its approximate location. Sign out any you don\'t recognise.', <<<'MD'
1. Open **Account › Devices & sign-ins**.
2. You see every device that is signed in: the browser, the phone or computer, the approximate place and when it was last used. **This device** marks the one you are using.
3. Select **Sign out** next to any device you don't recognise, or **Sign out all other devices**.
4. Then change your password under **Account › Profile**.

We email you when your account is used on a **new device** or from a **new place**. If that wasn't you, follow the steps above straight away. The location comes from the internet address, so it shows the nearest city, not an exact address.
MD],
            ['notifications-and-telegram', 'account', 'members', 'How do I choose my notifications or get them on Telegram?', 'Account › Notifications › Settings lets you pick topics and channels, and link Telegram in two taps.', <<<'MD'
1. Open **Account › Notifications** and select **Settings**.
2. Tick the topics you want (news, events, guidelines, knowledge hub) and the channels (email, portal, Telegram).
3. To use Telegram, select **Connect Telegram**. Telegram opens the society's bot: tap **Start**. You will see "linked" in the portal.
4. Use **Send a test** to check it works.

Important account messages such as decisions, invoices and receipts are always sent by email.
MD],
            ['privacy-and-data', 'account', 'members', 'How do I download my data or close my account?', 'Account › Privacy lets you download your data and send a privacy request.', <<<'MD'
Open **Account › Privacy**.

- **Download my data** gives you a file with your profile, membership, applications and payment history.
- **Send a request** asks the society to correct, restrict or delete your data. Financial records must be kept for the period the law requires, and the page explains this.
MD],

            // ---------------- Knowledge hub ----------------
            ['share-research', 'knowledge', 'members', 'How do I share my research, publication or grant?', 'Account › My research › New submission. A reviewer checks it before it appears in the knowledge hub.', <<<'MD'
1. Open **Account › My research** and select **New submission**.
2. Choose the type: publication, research in progress, grant, presentation, guideline or other.
3. Add the title, authors, year and a short abstract. Add a DOI or link and, if you can share it, the PDF.
4. Select **Submit for review**.

A reviewer checks it, usually within a week. You are told when it is published or if changes are needed. **Never upload patient-identifying information.**
MD],
            ['find-guidelines', 'knowledge', 'everyone', 'Where do I find guidelines and resources?', 'Knowledge hub › Guidelines & resources, with search and filters.', <<<'MD'
Open **Knowledge hub › Guidelines & resources**. Search by word or filter by type. Some documents are for members only: sign in with an active membership to download them. Download links expire after a short time for security, so open the page again if a link stops working.
MD],

            // ---------------- Events ----------------
            ['register-for-an-event', 'events', 'everyone', 'How do I register for an event?', 'Open the event and use the Register form. Members\' details are filled in for them.', <<<'MD'
1. Open **News & events › Events** and choose the event.
2. Select **Register**. If you are signed in, your details are filled in for you.
3. Check your details and send the form. You get a confirmation email with your reference.

Some events link to an outside registration page instead; the button takes you there. If the event is full you may be put on the **waiting list** and we tell you if a place opens. Signed-in members see their registrations under **Account › My events**, where they can also cancel.
MD],

            // ---------------- App ----------------
            ['install-the-app', 'app', 'everyone', 'How do I install the ESPHO app on my phone?', 'The portal installs like an app from your browser, with no app store, and opens pages you visited even offline.', <<<'MD'
**Android (Chrome):** open the site, then tap **Install the app** at the bottom of the page, or the browser menu (⋮) › **Install app** / **Add to Home screen**.

**iPhone (Safari):** tap the **Share** button, then **Add to Home Screen**.

**Computer (Chrome or Edge):** select the install icon in the address bar.

The app starts quickly, uses little data and opens pages you have already visited even without a connection. When you sign out, the pages saved on that device are cleared.
MD],
            ['slow-connection-tips', 'app', 'everyone', 'Tips for slow or expensive mobile data', 'The site is built to be light. A few habits make it even faster.', <<<'MD'
- Install the app: it keeps the design files on your phone, so pages load with less data.
- Pictures are compressed and load only when you scroll to them.
- Pages you opened before still open offline.
- Forms save your progress, so a dropped connection doesn't lose your application.
MD],

            // ---------------- Staff ----------------
            ['staff-admin-overview', 'staff', 'staff', 'Admin area: where everything is', 'The admin menu is grouped by job. You only see the parts your role allows.', <<<'MD'
Open **Admin** from the top bar. The left menu is grouped:

- **Overview**: your dashboard, tailored to your role, and site analytics.
- **Membership**: applications, members, levels and imports.
- **Finance**: invoices, payments, bank transfers, refunds and settlements.
- **Website**: pages, news, events and registrations, resources, media, people, gallery, partners, **Appearance** (themes and homepage layout) and **Menus**.
- **Knowledge hub**: member submissions to review.
- **Society**: messages and support tickets, the help centre, email templates, users and roles, settings, security, audit log and system health.

What you can see and do depends on the permissions of your role. A super administrator can change roles under **Users & roles**.
MD],
            ['staff-review-applications', 'staff', 'staff', 'Reviewing membership applications', 'Open Applications, check details and documents, then approve, ask for a correction or reject.', <<<'MD'
1. Open **Admin › Applications**. New ones are at the top.
2. Open an application. Check the details and open the uploaded documents.
3. Choose **Approve**, **Needs correction** or **Reject**. A reason is required for corrections and rejections, and the applicant sees it.
4. Approving issues the invoice automatically and emails the applicant.

Every decision is recorded in the audit log.
MD],
            ['staff-members-crud', 'staff', 'staff', 'Adding, editing and removing members', 'Members › Add member creates an account; open a member to edit, change status or level, or delete.', <<<'MD'
- **Add a member:** Admin › Members › **Add member**. Enter the name, email, phone and level. The member gets an email to set their password.
- **Edit:** open the member and select **Edit details**.
- **Status and level:** use the boxes on the member page. A reason is required and is recorded.
- **Delete:** only roles with *Delete member accounts* can do this. Invoices and receipts are kept for the accounts, but the person's sign-in and personal profile are removed.
- **Export:** Members › Export gives a CSV of the current filter.
MD],
            ['staff-publish-content', 'staff', 'staff', 'Writing and publishing pages, news and events', 'Write in the editor, preview, then submit for review or publish. You can schedule a publish time.', <<<'MD'
1. Open **Admin › Website** and choose Pages, News, Events or Resources. Select **New**.
2. Write in the editor. The toolbar has headings, **bold**, *italic*, underline, colours, highlight, fonts and sizes, bullets and numbering, alignment, links, pictures, tables and dividers.
3. Use **Preview** to see it as visitors will, or **HTML** for fine control.
4. Choose who can see it (public or active members) and add a cover picture.
5. Select **Save & submit for review**, or **Save & publish** if you are a publisher. Set **Publish at** to schedule it.

Pasting from Word or Google Docs keeps headings, lists and links and drops odd styling. Pictures you drag in are compressed automatically.
MD],
            ['staff-appearance-themes', 'staff', 'staff', 'Changing the site theme and homepage layout', 'Website › Appearance: pick one of nine themes, then order, show or hide homepage sections and choose each one\'s layout.', <<<'MD'
1. Open **Admin › Website › Appearance**.
2. Under **Themes**, select **Preview** to see a theme on the live site (only you see the preview). Select **Use this theme** to switch the whole site.
3. Under **Homepage sections and layouts**, use the arrows to change the order, untick **Show** to hide a section, and pick a layout for each one: for example news as cards, a headline list or a magazine, and partners as a moving slider or a logo grid.
4. Select **Save homepage layout**.

Themes use fonts already on people's devices, so changing theme never slows the site down.
MD],
            ['staff-menus', 'staff', 'staff', 'Editing menus and who sees each link', 'Website › Menus: add, rename, reorder and hide links, and limit links to visitors, members, staff or chosen roles.', <<<'MD'
1. Open **Admin › Website › Menus** and choose the menu: main menu, footer links, footer small print or the member account menu.
2. The first time, select **Start editing this menu**.
3. **Add a link**: write the text, choose where it goes (a site page, a content page, a "smart" link such as *Join* that changes for signed-in members, or any address), pick an icon and a short description.
4. Under **Who sees this link**, choose everyone, visitors who are not signed in, anyone signed in, active members, staff, or only certain roles.
5. Use the arrows to reorder, **Edit** to change, and the bin to remove. **Reset to built-in menu** undoes everything.
MD],
            ['staff-support-tickets', 'staff', 'staff', 'Answering support tickets', 'Society › Messages: open a request, reply or add an internal note, and set its status.', <<<'MD'
1. Open **Admin › Society › Messages**. Open requests are shown first.
2. Open one to see the whole conversation.
3. Write a **reply** (emailed to the person, and shown in their account if they have one) or an **internal note** (staff only).
4. Choose the status: in progress or closed. A person can reopen a closed request by replying.

You are notified of new requests if your role has *Answer help and support tickets*. Keep the help centre up to date under **Society › Help centre**: if several people ask the same question, write a help page for it.
MD],
            ['staff-event-registrations', 'staff', 'staff', 'Managing event registrations', 'Turn on online registration for an event, then view, add, edit, export or cancel registrations.', <<<'MD'
1. Edit the event and set **Registration** to *On this site*. Optionally set a capacity and a closing date.
2. Registrations appear under **Admin › Website › Event registrations**. Filter by event or status.
3. Open one to see the details, **Edit** to change the status (confirmed, waiting list, attended, cancelled), or delete it.
4. **Add registration** records someone who registered by phone or on paper.
5. **Export CSV** gives an attendance list.

The person is emailed when their status changes.
MD],
            ['staff-security-sessions', 'staff', 'staff', 'Sign-in log, sessions and devices', 'Society › Security shows who is signed in, from which device and area, and lets you sign out any session.', <<<'MD'
- **Active sessions** lists everyone signed in now: device, browser, approximate location and last activity. Select **Sign out** to end one session, or **Sign out everywhere** to end all of a person's sessions.
- **Sign-in history** lists every sign-in and failed attempt, with filters. Rows marked **New device** or **New place** are the first time we saw that device or country for the person.
- People are emailed when their account is used from a new device or place.

Use this when someone loses a phone, leaves a role, or a sign-in looks suspicious.
MD],
            ['staff-daily-optimisation', 'staff', 'staff', 'Daily automatic optimisation and system health', 'Every night the portal tidies itself and records a report under System health.', <<<'MD'
Every night at 03:30 (Addis Ababa time) the portal, without anyone having to do anything:

- clears expired sessions, password-reset tokens and old cache entries,
- removes old temporary uploads and very old sign-in records,
- compacts the database tables,
- rebuilds the configuration, route, view and event caches so pages stay fast,
- checks the size of pictures and shrinks any that are too large.

The result is shown under **Society › System health** with the time it ran. Users with *View system health* can also select **Run optimisation now**.
MD],
        ];
    }
}
