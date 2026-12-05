## Version 1.0.0 (2026120503)
* Feature: AI assistant. An account of its own answers requests and follow-up questions in the support forums with the AI subsystem of Moodle (action "Generate text"), given the conversation and the knowledge found in the knowledge base courses. In review mode the first level support, the supporter of the issue or the platform team is notified and checks, changes and posts or discards the reply on a review page; in automatic mode replies the AI is sure about are posted at once. The assistant stays out of discussions somebody else has answered and of closed issues, and answers at most a configurable number of times per discussion. Posted replies say that an AI wrote them and who checked them; the support form tells people that an AI may answer. New settings *AI assistant*, *Replies per discussion*, *Instructions for the AI assistant*; new table local_ai_helpdesk_aireplies, capability local/ai_helpdesk:reviewaireplies, message provider aireply and ad hoc task generate_ai_reply.
* Feature: The Wizard (local_wizard) as optional engine of the AI assistant (setting *AI engine*, shown when it is installed). It looks things up with its read-only skills before it answers and runs as the account of the AI assistant with the new role *AI helpdesk assistant*, which prohibits the memory skills. New skill local_ai_helpdesk.search_knowledge for the Wizard, with the capability local/ai_helpdesk:skill_local_ai_helpdesk_search_knowledge.
* Bugfix: The Wizard engine works in the course of the support forum. In the context of the forum, local_wizard 1.0.6 looked the activity up as a booking and failed with a database error on sites without mod_booking.
* Bugfix: Replies on the issue page and of the AI assistant used the string "Re:" of mod_forum, which is deprecated from Moodle 5.0 on; there a reply has the subject of the post, like in the forum.
* Bugfix: The link to the search of the Moodle documentation contained "&amp;" in its address.
* Bugfix: The capabilities of the helpdesk were listed without a name on the permission pages.
* Feature: Knowledge suggestions. While the subject of a support request is typed, the form suggests matching activities, pages, book chapters and glossary entries of the chosen knowledge base courses (with global search, through the search engine of the site), and links to the Moodle documentation of the current page and a documentation search. Only content the person may see is suggested. New settings *Suggest knowledge while typing*, *Knowledge base courses* and *Link the Moodle documentation*; new web service local_ai_helpdesk_search_knowledge.
* Bugfix: The subject field of the support form was a telephone number field, so phones showed a number pad.
* Rename: The plugin is called local_ai_helpdesk (directory local/ai_helpdesk), as the name local_helpdesk is taken in the Plugins directory. The table of guest tickets is called local_ai_helpdesk_guests to stay within the 28 characters Moodle allows for table names. The upgrade steps of the unreleased local_helpdesk are gone; there is no migration from local_helpdesk, the one from local_edusupport stays.
* Compatibility: Supports Moodle 4.5 to 5.3. The guest ticket user is created with \core\user::create_user() on Moodle 5.3. CI tests Moodle 4.5, 5.0, 5.1, 5.2 and 5.3.
* Bugfix: On the issue page of Moodle 4.5 and later, the forum's own controls covered the buttons of the helpdesk. The forum tools are hidden by the stylesheet now instead of by rewriting the markup, and the helpdesk actions have a row of their own.
* Bugfix: Deleting a course unregistered the wrong support forum (the registry id was passed as forum id).
* Bugfix: The supporters page listed the first level support of courses too, and saving such a row turned the person into platform support. It shows and edits the platform team only.
* Bugfix: Editing a post added another "Re:" to its subject every time.
* Release: The release workflow builds the package with git archive and the root directory "ai_helpdesk", so it can be installed from the ZIP file, and hands that package to the Plugins directory.
* Standards: No inline JavaScript any more: the request form, the page before it and the choice of the dedicated supporter use AMD modules and data attributes. Markup built in JavaScript (supporter selection, contact list, buttons, spinner) and the tables of the migration and first level pages come from Mustache templates.
* Standards: All texts come from language strings, including the support team role and error messages, in English and German. Missing and unused strings fixed.
* Standards: The edusupport migrator reads the old settings with get_config() instead of querying config_plugins; recordsets for the privacy export, the cleanup task and other potentially large reads.
* Tests: Every global function has the frankenstyle prefix (checked by a test), deleting a course.
* Standards: Every parameter and return value has a type declaration; a return value has one type ("nothing" is null, no more false|object or bool|int). Only the parameters of moodleform overrides stay untyped, as their core parents are. A test checks this for all classes and functions. close_issue returns a boolean.
* Refactoring: The class local_ai_helpdesk\lib is split into classes under classes/local: issue\{issue_manager, status, closed_prefix, subscriptions}, supporter\{platform_team, course_support, deduplicator}, supportforum\registry, request\central_forum, help_menu, navigation and forum_attachments. lib.php only holds the callbacks core calls, each handing over to one of them; course deletion uses the hook before_course_deleted.
* Cleanup: Unused variables, globals and a forum lookup through a global variable removed, as found by PHP Mess Detector.
* Documentation: README rewritten with installation, configuration and use, new screenshots.
* Security: A reply on the issue page always goes into that issue, below a post of it; the discussion and parent in the hidden form fields are no longer trusted. The descriptions and posts in the mails to the support address, to subscribers and to guests are formatted and cleaned with format_text() instead of being sent as the author wrote them.
* Security: Only site administrators can save the account manager settings.
* Security: Supporters can only edit and delete posts that belong to the issue they are looking at, forwarding, revoking and deleting need a session key, names are escaped in the dialogues.
* Bugfix: Attachments are served again, tickets keep their author in group mode, hidden course categories stay hidden unless they hold a support forum.
* Removed the debug page testreminder.php.
* Security: Tickets are counted per person or per address instead of per session, screenshots have to be pictures of acceptable size, a ticket can only go into a group of its author, and people who are not logged in are no longer told who supports a course. Mail addresses of supporters are not handed out any more.
* Standards: Web services moved to classes/external on the core_external API with context validation, forms moved to the form namespace, status constants are class constants of lib, role set up through the role API, new db/uninstall.php takes back the capability prohibitions, the role and the guest user, settings only built for the full admin tree, no concatenated SQL, broken db/mobile.php removed.
* Performance: The issue list asks the database a fixed number of times instead of five to seven times per issue.
* Cleanup: unused strings, unused methods, the never used column archiveid, commented out code and a debug mode of the reminder task removed; the reminder task only handles the one issue it is queued for; no role id or unbounded recursion in the enrolment helper; the account manager queries take parameters.
* Bugfix: The guest ticket user is loaded completely after it was created, so its name can be built.
* Tests for the issue list, the reminder and cleanup tasks, account managers, the page hooks and requests filed without logging in.
* Modernisation: main.js rewritten as an ES module without jQuery string building; buttons carry data-action attributes handled by the small module local_ai_helpdesk/actions, so there are no inline onclick handlers and the dialogues are only loaded when used. Markup carries the Bootstrap 5 attributes and classes next to the Bootstrap 4 ones. One stylesheet with prefixed classes; the spinner is styled again.
* Removed html2canvas: nothing called it, screenshots are uploaded by the person filing the request.
* Improvement: The help menu cache respects the language and is purged when a setting changes. All strings are available in German, icon titles are translated.
* Security: The address of a guest is stored with the ticket (new table local_ai_helpdesk_guests) instead of being read from the title of the discussion.
* Port of local_edusupport 2.8.0 to local_ai_helpdesk.
* New: Migrate all data of an existing local_edusupport installation from the plugin settings or via CLI.

# History of local_edusupport

## Version 2.7.1 (2026022300)
* Improvement: Added a tooltip when hovering over helpdesk icon in navigation toolbar.
* Improvement: Migrate hooks implementation to new Moodle Hooks API.
* Bugfix: Make sure e-mails are still sent to assigned supporters even when setting 'sendsupporterassignments' is turned off.