# AI Helpdesk (local_ai_helpdesk)

Helpdesk turns Moodle forums into a support desk with up to three support levels. People ask for
help from any page with a help button in the navigation bar, optionally with a screenshot. The request
becomes a forum discussion in a support forum, where the first level support of that course answers it.
Whatever the first level cannot solve is forwarded to the platform support team (2nd and 3rd level),
which works on it in an issue list of its own.

It is made for platforms that host many organisations, for example many schools: every school gets its
own support course with its own first level support, and one platform team behind all of them.

Helpdesk is the successor of [local_edusupport](https://github.com/Wunderbyte-GmbH/moodle-local_edusupport).
Existing sites can migrate all their data, see [Migrating from local_edusupport](#migrating-from-local_edusupport).

## Features

* Help button in the navigation bar on every page, optionally a menu with extra links (manual, FAQ, ...).
* Requests are filed in a dialogue on the page where the problem occurred. The address of the page and a
  screenshot can be sent along.
* Requests are ordinary forum discussions: notifications, replies, attachments and permissions work as in
  every Moodle forum. With separate groups every person gets a private group with the support team.
* First level support per course, or per category of courses with one support forum for all of them, second
  and third level support for the whole platform.
* Issue list for the platform team: own issues, subscribed issues, other and closed issues, status, priority,
  assignment, filter and holiday mode.
* Optional: requests without logging in (answered by e-mail), predefined subjects, a page shown before the
  form, account managers, reminders, automatic deletion of old closed issues, spam protection.
* Suggestions from knowledge base courses and the Moodle documentation while the subject of a request is typed.
* Optional AI assistant: an account of its own answers requests with the AI provider of the site. A supporter
  checks, changes and posts its replies, or, in automatic mode, replies the AI is sure about are posted at once.
* Reports and exports with the report builder of Moodle: support requests with the time to the first answer and
  to closing, all posts of the requests, and the replies of the AI assistant.
* Privacy API, events, report builder report of all supporters, English and German language packs.

Helpdesk is free software. It needs no licence key and no subscription. Only the optional AI assistant uses
an external service: the AI provider configured in Moodle.

## Requirements

* Moodle 4.5 to 5.3
* PHP 8.1 or later
* No other plugins. Helpdesk builds on the core forum module (mod_forum).

## Installation

Install it like any other Moodle plugin:

* **From the Moodle plugins directory:** *Site administration > Plugins > Install plugins*, search for
  "AI Helpdesk", or download the ZIP file from https://moodle.org/plugins/local_ai_helpdesk and upload it there.
* **With git:** clone the repository into `local/ai_helpdesk` of your Moodle installation:

  ```
  git clone https://github.com/Wunderbyte-GmbH/moodle-local_ai_helpdesk.git local/ai_helpdesk
  ```

  Then open *Site administration > Notifications*, or run `php admin/cli/upgrade.php`.

The installation creates the role **Helpdesk Team**, which Helpdesk assigns to the supporters in the
support forums.

## Configuration

All settings are in *Site administration > Plugins > Local plugins > AI Helpdesk*.

### How support works

```mermaid
flowchart LR
    R["Request<br/>help button on any page"] --> F["Support forum<br/>of the course or category"]
    F --> L1["1st level<br/>support of the course"]
    L1 -- forwards --> L2["2nd level<br/>platform team, no area"]
    L2 -- assigns --> L3["3rd level<br/>platform team with an area"]
    C["Central support forum<br/>everybody else"] --> L2
```

1. **Request.** Somebody uses the help button. The request becomes a discussion in a support forum, in a group
   that only the person and the support can see.
2. **1st level: the support of a course.** People assigned by name in each support course, usually its
   teachers, answer in the forum. What they cannot solve they forward to the platform team. A course without
   first level support forwards every request at once, and so does the central support forum, which takes the
   requests of everybody who has no support forum of their own. The courses of a category can share one support
   forum, answered by the first level support of the course that holds it. With one central forum for everybody
   there is no first level at all.
3. **2nd level: the platform team.** Members of the platform team without an area. A forwarded request is
   assigned to the dedicated supporter of its forum, or else to a member who is *Assignable automatically*, and
   shows in the issue list of the team.
4. **3rd level: specialists.** Members of the platform team with an area, such as "Technical" or "Pedagogy". The
   2nd level assigns them the issues of their area. Untick *Assignable automatically* for them unless they should
   get forwarded requests as well.

The area is not the level of a person: "1st level" as an area makes somebody 3rd level support for an area
called "1st level". The platform team page, the setup and *System status* point out areas that read like a
level. The setup, the forums of a course, the first level support of a course and the platform team page show
this as a diagram, with the level that is set up there marked.

### Setup

*Site administration > Plugins > Local plugins > Set up AI Helpdesk* (or *Start the setup* at the top of the
settings page) leads through the setup in steps, and shows afterwards how the helpdesk is set up:

![The setup](doc/setup.png)

1. **How requests reach the support team.** *One support forum for everybody*: every request goes to one
   central forum, where each person has a group of their own; the platform team answers. *Support forums in
   courses or categories*: courses, or the courses of a category together, have support forums of their own,
   answered first by their first level support, with a central forum for everybody else. *E-mail only*: requests are sent by e-mail and answered by e-mail.
2. **Support forum.** *Create a support course* creates a course with a forum in separate groups and makes the
   forum the central support forum; nobody is enrolled until they file a request. Or choose a course and make
   one of its forums a support forum. A central forum that everybody could read is switched to separate groups
   with one click.
3. **Platform team.** Whoever sets the helpdesk up is suggested as the first member.
4. **First level support** of each support course, with forums in courses only.
5. **More options**: the AI assistant, requests of guests, notifications.
6. **Test request**: file a request and see it arrive in the issue list.

Until there is a support forum, every request is sent by e-mail to the *E-mail address for requests*, or to the
support contact of the site if that setting is empty, and nothing shows in the issue list. As long as that is
the case, and *E-mail only* was not chosen on purpose, site administrators see a warning on the pages of the
site administration that leads to the setup. The setup, the top of the settings page and *Site administration >
Reports > System status* list what keeps requests from reaching somebody: a support forum, a central support
forum in *Separate groups* mode, members of the platform team, first level support of the support courses, an AI
provider for the AI assistant.

The sections below describe each part in detail.

### 1. Choose the platform support team (2nd and 3rd level)

*Site administration > Plugins > Local plugins > AI Helpdesk > Supporters*

![Choose the platform support team](doc/choosesupporters.png)

Search the members of the platform support team by name or e-mail address in *Add to the platform team*;
several people can be added at once. Leave *Area (3rd level only)* empty for the 2nd level. An area makes the
person 3rd level support for it, for example "Technical" or "Pedagogy", so that the 2nd level knows to whom to
assign special issues; the list of members shows the level of everybody. Do not enter a level as area: first
level support is assigned in the courses. Untick *Assignable automatically* for people who should not be picked
when an issue is forwarded. The area and *Assignable automatically* can be changed in the list of members later.

### 2. Choose the support forums

Create a course with a forum of the type *Standard forum for general use* for every group of people you
support, for example one per school. As site administrator, open the course and choose *More > Choose
forums for Helpdesk* in the course navigation.

![Choose the support forums of a course](doc/chooseforums.png)

* **Course support forum** turns the forum into a support forum.
* **Central support forum** makes one forum the support forum of the whole site. Everybody who opens the
  help dialogue is enrolled into its course as a student, and a group is created for each person. This keeps
  requests private, so set the forum to *Separate groups*.
* **Dedicated** names the member of the platform team who is responsible for everything forwarded from
  this forum. Otherwise one of the assignable members is chosen at random.

Helpdesk protects support forums from being deleted by accident. Disable a support forum here before you
delete it.

#### The support forum of a category

The courses of a category can share one support forum, for example all courses of a faculty. Open the category
and choose *Support forum of the category* in its administration menu (or follow *Support forum of the category*
on *Choose forums for Helpdesk* of a course in it), choose a forum and save.

![The support forum of a category](doc/categoryforum.png)

* **Who may choose:** everybody with the capability `local/ai_helpdesk:choosecategoryforum` in the category, by
  default managers. A manager of a category looks after the support of its courses without being a site
  administrator.
* **Which forums:** the forums for general use of the courses in the category and its subcategories, best one in a
  course for the support of the category. The forum becomes a support forum and is put into *Separate groups*. The
  central support forum and forums that serve another category are not offered.
* **Who files requests there:** everybody enrolled in a course of the category or of one of its subcategories.
  When they file their first request they are enrolled in the course of the forum as students and get a group of
  their own, so nobody reads the requests of others. A subcategory with a support forum of its own uses that one.
  A course with a support forum of its own offers both, its own first.
* **Who answers:** the first level support of the course that holds the forum (see the next section). What they
  cannot solve they forward to the platform team as usual.

*None of its own* ends the service of the forum to the category; it stays a support forum of its course. When a
category is deleted, its forum no longer serves it. The setup and *System status* warn when the forum of a
category is not in *Separate groups* or its course was moved out of the category.

### 3. Assign the first level support of each course

The first level support is assigned by name, per course. In the support course choose *More > First level
support*, press *Assign first level support* and pick the people who answer the requests of that course.

![First level support of a course](doc/coursesupporters.png)

* Who may assign: everybody with the capability `local/ai_helpdesk:assignsupporters` in the course, by default
  managers and teachers.
* Who can be assigned: people enrolled in the course who may start discussions in the forum and see hidden
  activities, which by default means the teaching staff of that course and not its students.

A support course without first level support hands every request to the platform team directly.

*Site administration > Plugins > Local plugins > All support users* lists both levels with the courses they
support.

![All support users](doc/supporters-overview.png)

On a site that comes from an earlier version, where the first level was everybody who could edit the course,
*Site administration > Plugins > Local plugins > Fill first level support from course rights* assigns exactly
those people once. It shows what it would do before it changes anything.

### 4. Further settings

| Setting | What it does |
| --- | --- |
| E-mail address for requests | Where requests of people who reach no support forum are sent. Empty: the support contact of the site. |
| Extra links | Turns the help button into a menu with additional links, one per line: `name\|url\|icon\|target`. |
| FAQ link, confirm FAQ | Asks people to confirm that they have read the FAQ before they file a request. |
| Page before the support form | Shows a text, for example the most frequent questions, before the form. |
| Predefined subjects | A list of subjects to choose from instead of a free text field. |
| Show the support contacts | Names the first level support to the person filing a request. |
| Guest mode | Lets people who are not logged in file requests. They are answered by e-mail. |
| Spam protection | Limits how many requests a person or an address may file in a period. |
| Priorities, holiday mode, user links | Options of the issue list of the platform team. |
| Account managers | Lets people choose their account manager in the request form (button *Set account managers*). |
| Reminders | Reminds the responsible supporter of issues nobody has worked on for a while. |
| Notifications | Which e-mails people receive when an issue is forwarded, assigned or closed. |
| Deletion threshold | Removes closed issues from the issue list after the given time. The forum discussions stay. |

### 5. Knowledge suggestions

While people type the subject of a request, the form shows content that may already answer it, below the
subject field. Choose the *Knowledge base courses* in the settings, for example a course with FAQ pages, books
or a glossary. The suggestions come from:

* **Knowledge base courses:** the names of their activities, pages, book chapters and glossary entries. With
  global search switched on, the search engine of the site is used instead (for people who may use global
  search). Only what the person may see is suggested.
* **Moodle documentation** (*Link the Moodle documentation*): the documentation of the page the request is
  filed from, as linked in the footer, and a search for the subject. These are links the person opens; the
  site does not contact the documentation.

*Suggest knowledge while typing* switches the suggestions off.

### 6. AI assistant

The AI assistant answers requests in the support forums under an account of its own, *AI Assistant*, which is
created when it writes its first reply and cannot log in. It writes with the action *Generate text* of the AI
subsystem of Moodle, so first set up an AI provider (*Site administration > General > AI > AI providers*) and
enable the action there. Then choose in the section *AI assistant* of the Helpdesk settings:

* **AI assistant:** *Off*; *Write replies, a supporter reviews and posts them*; or *Post replies the AI is
  sure about right away, the others after review*.
* **Replies per discussion:** how often the assistant answers in one discussion (default 3).
* **Instructions for the AI assistant:** added to the built-in instructions, for example on the tone of the
  replies or topics to leave to the support team.

#### The Wizard as engine

With the [Wizard](https://github.com/Wunderbyte-GmbH/moodle-local_wizard) (local_wizard) installed, the setting
*AI engine* offers it instead of the AI subsystem. The Wizard is an AI agent: before it answers, it can look
things up with its skills, for example the content of the site (`core.find_content`), the Moodle documentation
(`wizard.explain_docs`, once its documentation index is set up), the knowledge base courses
(`local_ai_helpdesk.search_knowledge`, a skill of this plugin) or why somebody cannot see something
(`core.diagnose_permissions`, `core.diagnose_notifications`).

The Wizard runs as the account of the AI assistant. With the first reply the helpdesk gives that account the
system role *AI helpdesk assistant*, which allows using the Wizard and the skills above, and nothing that
changes the site. Edit the role to allow more or less; to let the assistant diagnose other people, it also
needs the capabilities those skills check, such as `moodle/role:review`. Skills that remember things
(`wizard.remember` and its relatives) stay prohibited whatever the role says, because the account answers many
people. Every reply is a conversation of its own in the Wizard, and a reply that proposes a change is not used.
The privacy mode of the Wizard applies to the request.

The assistant answers a new request and every follow-up question of the person who asked. It stays out of
a discussion as soon as somebody else, for example the support team, has written in it, after the number of
replies per discussion, and in closed issues. It is given the subject, the conversation of the discussion
(without private replies), the knowledge found in the knowledge base courses with the permissions of the
person who asked, the enabled activities of the site and the link to the Moodle documentation. It is told
not to invent facts and to say honestly when it cannot answer. Replies are written in the background by an
ad hoc task, so cron has to run.

## Using Helpdesk

### Filing a request

The help button sits in the navigation bar next to the messages. With extra links it opens a menu.

![The help button](doc/help-button.png)

*Contact support* opens the request form on the current page. People choose where the request goes (if they
have access to more than one support forum: the support forum of the course they are in comes first, then that of
its category), enter a subject and a description, and can attach a screenshot.
The address of the page is sent along automatically.

While the subject is typed, the form suggests content from the knowledge base courses and the Moodle
documentation that may already answer the question (see *Knowledge suggestions* above).

![The request form](doc/help-modal.png)

People with access to no support forum send their request by e-mail to the *E-mail address for requests*
(by default the support contact of the site) instead; the form says so before it is sent. People with the capability `local/ai_helpdesk:canforward2ndlevel` (by default teachers) can send a
request to the platform team straight away.

### First level: answering in the course

The request is a discussion in the support forum of the course, and the first level support answers it there
like in any forum. If they cannot help, they forward it with *Forward to the platform-support team*. An
automatic post in the discussion makes this visible to the person who asked. The first level can take the
issue back with the same button.

![Forwarding a discussion to the platform team](doc/issue-forward.png)

### Reviewing the replies of the AI assistant

A reply that waits for review is sent as a notification to the first level support of the course, or to the
supporter of a forwarded issue, or, if there is neither, to the platform team. They also find a robot button
with the number of waiting replies in the navigation bar. The review page shows the conversation, the
knowledge the AI was given and its reply in Markdown, marked if the AI is not sure about it. *Post reply*
publishes it, changed or not, in the name of the AI assistant with the note *checked by* and the name of the
reviewer; *Discard* drops it. A reply that was not used, because the person asked again or the support team
answered first, can no longer be posted. Replies posted in automatic mode carry the note that an AI wrote them.

### Platform team: the issue list

Members of the platform team find *Issues* in the navigation bar. The list has four tabs, each with the number
of its issues: *My issues* (open, I am responsible), *Watched* (open, I am notified, somebody else is
responsible), *All open* and *Closed*. It opens on *My issues* if there are any. The list shows the person who
asked, the course, the status, the priority, who is responsible and the last activity; it can be sorted by
every column, filtered by subject, status, priority, people, course and last activity, and downloaded. The
menu of each row takes the issue over (*Assign to me*), starts or stops watching it, sets its priority and
closes or reopens it. *Holidaymode* stops new issues from being assigned to oneself until a date.

![The issue list](doc/issue-manage.png)

The platform team does not need to be enrolled in the support courses. It only gets access to the discussions
that were forwarded to it. Opening an issue shows its facts above the discussion: status, priority, the person
who asked, who is responsible (with the area of a specialist), the course and a link to the discussion in the
forum, when it was forwarded and the last activity. The actions of the helpdesk sit next to them: take the
issue over, assign it to somebody else, watch it, close or reopen it and change its status; the replies are
written below.

![An issue of the platform team](doc/issue-discussion.png)

When an issue is closed, the subscriptions of the platform team are removed and an automatic post tells the
first level and the person who asked. The first level can forward it again if needed.

### Reports and exports

Helpdesk adds three report sources to the custom reports of Moodle (*Site administration > Reports > Report
builder > Custom reports > New report*):

* **Support requests**: one row per request, from the first level and forwarded to the platform team. Besides
  the subject, course, forum, the category the forum serves, the person who asked and the current supporter it has the level, status and
  priority, when the request was filed, first answered, forwarded and closed, the *time to first answer* and
  the *time to close*, who answered first, whether that was the AI assistant, and the number of replies.
* **Posts of support requests**: one row per post, the request and every reply, with who wrote it (the person
  who asked, the support team or the AI assistant). This is the export of the requests with their conversations.
* **Replies of the AI assistant**: one row per reply the assistant wrote or tried to write, with its state
  (posted, discarded, not used, failed, waiting for review), the engine, whether the AI was sure, the reviewer
  and the *time to review*.

Every report can be grouped and aggregated (for example the average time to the first answer per course or per
month), filtered, scheduled by e-mail and downloaded as CSV, Excel, ODS, JSON, HTML or PDF. Who may see a report
is set by its audience; the data is that of the whole site, so give access only to people who may read all
support requests. The help menu in the navigation bar has an entry *Reports* for the platform team, which leads
to the list of custom reports.

The first answer is the first reply of somebody other than the person who asked; the notes the helpdesk posts
itself, for example when an issue is assigned or closed, do not count. For requests filed before version
2026120600 the times are read from the forum when the plugin is upgraded, where such notes cannot be told
apart from answers.

## Capabilities

| Capability | Default | Meaning |
| --- | --- | --- |
| `local/ai_helpdesk:assignsupporters` | Manager, teacher | Assign the first level support of a course. |
| `local/ai_helpdesk:canforward2ndlevel` | Teacher | Forward a request to the platform team. |
| `local/ai_helpdesk:choosecategoryforum` | Manager | Choose the support forum of a category. |
| `local/ai_helpdesk:skill_local_ai_helpdesk_search_knowledge` | Authenticated user | Search the knowledge base courses with the Wizard. |
| `local/ai_helpdesk:reviewaireplies` | Manager | Post or discard replies of the AI assistant in a support forum. The first level support of the course and the platform team may always. |

## Privacy

Helpdesk implements the Moodle Privacy API. It stores who supports what, subscriptions to issues and, for
requests filed without logging in, the e-mail address given with the request. The requests themselves are
forum posts and are handled by the privacy provider of the forum.

The replies of the AI assistant are stored with the person who asked and the supporter who reviewed them, and
are exported and deleted with them. To write a reply, the subject and text of the request, the conversation of
its discussion and the knowledge found for it are sent to the AI subsystem of Moodle, which passes them on to
the AI provider; names and other details of the people are not sent. The support form tells people that an AI
may answer while the assistant is on.

For the reports, Helpdesk stores when each request was filed, first answered, forwarded and closed, and which
post answered it first. This holds no personal data of its own: who wrote the post is read from the forum.

The knowledge suggestions store nothing. What is typed as subject is searched on the site only; the links to
the Moodle documentation carry the subject and are opened by the person's browser when clicked.

## Migrating from local_edusupport

Helpdesk works the same way as local_edusupport. To move an existing site over:

1. Upgrade local_edusupport to version 2.8.0 or later.
2. Install local_ai_helpdesk next to it. Do not configure any support forum in Helpdesk yet: the migration keeps
   the record ids and only runs while Helpdesk is empty.
3. Open *Site administration > Plugins > Local plugins > Migrate from eduSupport*. The
   page first shows how many records will be taken over, nothing is changed before you confirm. On large sites
   you can use the command line instead: `php local/ai_helpdesk/cli/migrate_edusupport.php` (dry run) and
   `php local/ai_helpdesk/cli/migrate_edusupport.php --run`.
4. Check the issues in Helpdesk, then uninstall local_edusupport.

What is taken over: support forums, issues, supporters, subscriptions, all settings, waiting reminders and
mails, and the users' notification preferences. The support team role and the guest ticket user are renamed
and reused, so role assignments in the support forums and the authors of forum posts stay as they are.

After the migration local_edusupport no longer knows any support forum and therefore does nothing any more;
its issues, supporters and subscriptions remain in its tables as a backup until you uninstall it. Until then
its help button is still shown next to the one of Helpdesk. Log entries and notifications that were already
sent keep their reference to local_edusupport.

## Support and development

* Issues and feature requests: https://github.com/Wunderbyte-GmbH/moodle-local_ai_helpdesk/issues
* Maintained by [Wunderbyte GmbH](https://www.wunderbyte.at). Originally developed as local_edusupport by
  Digital Education Society and the Center for Learningmanagement.

## License

GNU GPL v3 or later, see [LICENSE](LICENSE).
