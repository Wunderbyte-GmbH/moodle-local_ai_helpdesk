<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English strings for local_ai_helpdesk.
 *
 * @package   local_ai_helpdesk
 * @copyright 2018 Digital Education Society (http://www.dibig.at)
 * @author    Robert Schrenk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['accountmanager'] = 'Your Account managers';
$string['accountmanagers'] = 'Account managers';
$string['accountmanagertitle'] = 'Account manager';
$string['ai'] = 'AI assistant';
$string['ai:description'] = 'The AI assistant answers support requests in the support forums, in the name of an account of its own. It needs an AI provider that offers the action "Generate text" (<a href="{$a}">AI providers</a>). The subject and text of a request, the conversation in its discussion and the knowledge found for it are sent to the AI provider. The names and other details of the people are not.';
$string['ai_helpdesk:assignsupporters'] = 'Assign the first level support of a course';
$string['ai_helpdesk:canforward2ndlevel'] = 'Can forward issues to platform support team';
$string['ai_helpdesk:reviewaireplies'] = 'Post or discard replies of the AI assistant';
$string['ai_helpdesk:skill_local_ai_helpdesk_search_knowledge'] = 'Search the knowledge base courses of the helpdesk with the Wizard';
$string['aiagent:firstname'] = 'AI';
$string['aiagent:lastname'] = 'Assistant';
$string['aiengine'] = 'AI engine';
$string['aiengine:coreai'] = 'Moodle AI subsystem: write a reply from the request and the knowledge found for it';
$string['aiengine:description'] = 'What writes the replies. The Wizard can also look things up with its skills before it answers, for example in the content of the site, the Moodle documentation or the knowledge base courses, and diagnose access problems. It runs as the account of the AI assistant with the role "AI helpdesk assistant", which is created with the first reply and allows the Wizard and a few skills that only read. Skills that remember things are always prohibited for it.';
$string['aiengine:wizard'] = 'Wizard (local_wizard): look things up with its skills, then reply';
$string['aiinstructions'] = 'Instructions for the AI assistant';
$string['aiinstructions:description'] = 'Further instructions in addition to the built-in ones, for example the tone of the replies or topics the assistant should leave to the support team. Write them in English for the best results.';
$string['aimaxreplies'] = 'Replies per discussion';
$string['aimaxreplies:description'] = 'The most replies the AI assistant posts in one discussion. After that, and as soon as somebody of the support team answers, it stays out of the discussion.';
$string['aimode'] = 'AI assistant';
$string['aimode:auto'] = 'Post replies the AI is sure about right away, the others after review';
$string['aimode:description'] = 'How the AI assistant answers new requests and follow-up questions in the support forums. Replies that wait for review are offered to the first level support of the course, the supporter of a forwarded issue or, without either, the platform team.';
$string['aimode:off'] = 'Off';
$string['aimode:review'] = 'Write replies, a supporter reviews and posts them';
$string['aireplies'] = 'AI replies to review';
$string['aireplies:count'] = 'AI replies to review ({$a})';
$string['aireplies:none'] = 'There are no AI replies waiting for your review.';
$string['aireply:conversation'] = 'Conversation';
$string['aireply:discard'] = 'Discard';
$string['aireply:discarded'] = 'The reply was discarded.';
$string['aireply:empty'] = 'The AI gave an empty answer.';
$string['aireply:footer:auto'] = 'This reply was written by an AI assistant.';
$string['aireply:footer:reviewed'] = 'This reply was written by an AI assistant and checked by {$a}.';
$string['aireply:formnotice'] = 'Your request may first be answered by an AI assistant. For that, its text is sent to the AI provider of this site.';
$string['aireply:message'] = 'Reply';
$string['aireply:message_help'] = 'The reply the AI assistant wrote, in Markdown. Change it as needed before you post it. It is posted in the name of the AI assistant, with a note that you checked it.';
$string['aireply:noengine'] = 'No AI provider offers the action "Generate text".';
$string['aireply:notconfident'] = 'The AI is not sure that this reply answers the request.';
$string['aireply:notification:body'] = 'The AI assistant wrote a reply to the support request "{$a->subject}". Check it, change it if needed and post it, or discard it: {$a->url}';
$string['aireply:notification:subject'] = 'AI reply to "{$a}" waits for your review';
$string['aireply:opendiscussion'] = 'Open the discussion in the forum';
$string['aireply:post'] = 'Post reply';
$string['aireply:posted'] = 'The reply was posted.';
$string['aireply:providererror'] = 'The AI provider could not write a reply: {$a}';
$string['aireply:review'] = 'Review AI reply';
$string['aireply:role:assistant'] = 'AI assistant';
$string['aireply:role:person'] = 'Person who asked';
$string['aireply:role:support'] = 'Support team';
$string['aireply:sources'] = 'Knowledge given to the AI';
$string['aireply:state:discarded'] = 'This reply was discarded.';
$string['aireply:state:failed'] = 'The AI could not write this reply.';
$string['aireply:state:outdated'] = 'This reply was not used: the person asked again or the support team answered first.';
$string['aireply:state:posted'] = 'This reply was posted.';
$string['aireply:state:queued'] = 'The AI is still writing this reply.';
$string['aireply:unsure'] = 'AI unsure';
$string['aireply:wizardaction'] = 'The Wizard proposed a change to the site, which the AI assistant does not make.';
$string['aireply:wizardunavailable'] = 'The Wizard cannot be used: {$a}';
$string['aireply:written'] = 'Written';
$string['assigned'] = 'Assigned';
$string['assistantrole'] = 'AI helpdesk assistant';
$string['assistantrole:description'] = 'The role of the account of the AI assistant of the helpdesk at the system level: what it may look up with the Wizard. Created by the helpdesk; skills that remember things stay prohibited.';
$string['auto2ndlvl'] = 'Auto forward 2nd';
$string['auto2ndlvl:description'] = 'Automatically forward all tickets to 2nd level support';
$string['autoassign'] = 'Assignable automatically';
$string['be_more_accurate'] = 'Please be more accurate when describing your problem!';
$string['cachedef_spamprotect'] = 'Counts the tickets filed by a person or from an address';
$string['cachedef_supportmenu'] = 'Cache for the supportmenu';
$string['capstocheck'] = 'Capabilties that are checked';
$string['changes_saved_fail'] = 'Changes could not be saved.';
$string['changes_saved_successfully'] = 'Changes saved successfully.';
$string['changestatus'] = 'Change status';
$string['contactphone'] = 'Telephone';
$string['coursecategorydeletion'] = 'You are trying to remove a category, that contains supportforums. Please ensure, that you disable the support forums first!';
$string['coursesupporters'] = 'First level support';
$string['coursesupporters:assign'] = 'Assign first level support';
$string['coursesupporters:assign_help'] = 'Only people enrolled in this course who may both start a discussion in a forum and see hidden activities can be chosen. That is what separates teaching staff from students. Somebody assigned site wide but not enrolled here cannot be picked.';
$string['coursesupporters:description'] = 'These people answer the support requests filed in this course. If nobody is assigned, requests go straight to the platform support team.';
$string['coursesupporters:none'] = 'Nobody is assigned yet, so requests go straight to the platform support team.';
$string['coursesupporters:nosupportforum'] = 'This course holds no support forum, so no requests can be filed here.';
$string['create_issue'] = 'Contact support';
$string['create_issue_error_description'] = 'Your issue could not be stored!';
$string['create_issue_error_title'] = 'Error';
$string['create_issue_success_close'] = 'close';
$string['create_issue_success_description'] = 'Your issue has been stored. We will help you as soon as possible!';
$string['create_issue_success_description_mail'] = 'Your issue has been sent by mail. We will help you as soon as possible!';
$string['create_issue_success_goto'] = 'View issue';
$string['create_issue_success_responsibles'] = 'Contact person for this ticket is/are:';
$string['create_issue_success_title'] = 'Success';
$string['cron:deleteexpiredissues:title'] = 'delete expired issues';
$string['cron:reminder:intro'] = 'This is a friendly reminder about an open issue, that is assigned to you as assigned supporter!';
$string['cron:reminder:title'] = 'A user is waiting for your support';
$string['cron:sendmail:title'] = 'Send a mail belonging to a support request';
$string['customfieldname'] = 'customfieldname for group mode';
$string['customfieldname:description'] = 'customfieldname for group mode';
$string['dedicatedsupporter'] = 'Dedicated';
$string['dedicatedsupporter:not_successfully_set'] = 'Dedicated supporter could not be set';
$string['dedicatedsupporter:successfully_set'] = 'Successfully set dedicated supporter';
$string['deletethreshhold'] = 'Delete closed issues after';
$string['deletethreshhold:description'] = 'Set the threshhold for the deletion of closed issues in the issues view. This only affects the issues page, but not the forum posts. 0 means to keep closed issues forever (not yet recommended)';
$string['description'] = 'Describe the problem encountered including the link to the page/course where the problem occured';
$string['description_missing'] = 'A detailed description of the problem is missing';
$string['email_to_xyz'] = 'Send mail to {$a->email}';
$string['enableprepage'] = 'Show a page before the support form';
$string['enableprepage:description'] = 'Shows the text below before the support form, for example hints or a link to the FAQ. From there people continue to the form.';
$string['error:mailnotsent'] = 'The mail to {$a} could not be sent.';
$string['error:notasupporter'] = 'Only members of the support team can hand over an issue.';
$string['error:notasupportforum'] = 'This discussion is not part of a support forum, so it cannot be assigned.';
$string['error:targetnotasupporter'] = 'The selected person is not a member of the support team for this course.';
$string['error:unknowndiscussion'] = 'This discussion no longer exists.';
$string['extralinks'] = 'Extralinks';
$string['extralinks:description'] = 'If you enter links here, the "help"-Button will be a menu instead of button. It will include the "help"-Button as first element, and all extra links as additional links. Enter links line by line in the following form: linkname|url|faicon|target';
$string['faqlink'] = 'FAQ-link';
$string['faqlink:description'] = 'link to FAQ';
$string['faqread'] = 'Please confirm that you have read the FAQ';
$string['faqread:description'] = 'I confirm, that I have read the <a href="{$a}" target="_blank">FAQ</a> prior to posting my question.';
$string['firstlvlgroupmode'] = '1st level support group modus';
$string['firstlvlgroupmode:description'] = 'Enables group mode so that non teachers (other roles) get connected based on a customfield and can answer in the courseforum (make sure to give the role "canforward2ndlevel" right. Also enable group mode in course and set forum to seperate groups.';
$string['furtherquestions'] = 'As you have posted a support request as guest user, you can not reply or post further comments for that issue. If you want to have further support please register on {$a->sitename}.';
$string['guestmail'] = 'Your e-mail';
$string['guestmodedisabled'] = 'Requests without logging in are not accepted on this site.';
$string['guestmodeenabled'] = 'Guestmode active';
$string['guestmodeenabled:description'] = 'Guests can now also post supporttickets. These tickets get answered by mail';
$string['header'] = 'Request for help in &nbsp;<i>{$a}</i>';
$string['holidaymode'] = 'Holidaymode';
$string['holidaymode_end'] = 'End holidaymode';
$string['holidaymode_is_on'] = 'Holidaymode is on';
$string['holidaymode_is_on_descr'] = 'As long as you are on holidays, no new issues will be assigned to you.';
$string['holidaymodeenabled'] = "Activate holidaymode";
$string['holidaymodeenabled:description'] = "Holidaymode: Supportuser don't get tickets till a set date.";
$string['invalidmail'] = 'Please enter a vaild email address';
$string['issue'] = 'Issue';
$string['issue:assigned'] = 'You have been assigned to this issue:';
$string['issue:countassigned'] = 'Subscribed issues';
$string['issue:countclosed'] = 'Closed issues';
$string['issue:countcurrent'] = 'Open issues';
$string['issue:countother'] = 'Other issues';
$string['issue_assign'] = 'Assign issue';
$string['issue_assign_me'] = 'Assign to me';
$string['issue_assign_nextlevel'] = 'Forward to the platform-support team';
$string['issue_assign_nextlevel:error'] = 'Sorry, this issue could not be forwarded to the platform support team';
$string['issue_assign_nextlevel:post'] = '<p>We are happy to inform you that your support request has been assigned to the {$a->sitename} support team!</p>

<p>You will receive an answer to your question shortly. Please understand that some issues take longer to resolve and it might take a few days before we can provide you with a solution.</p>
<p>You are receiving this email because you asked the support team for help via a support request. You can find all your request under {$a->supportforumname} on {$a->sitename}.</p>
<p>We wish you a great learning experience!</p>

<p>Your {$a->sitename} team</p>';
$string['issue_assigned:subject'] = 'Support request has been assigned';
$string['issue_close'] = 'Close issue';
$string['issue_closed:post'] = 'This issue closed was closed by <a href="{$a->wwwroot}/user/view.php?id={$a->fromuserid}">{$a->fromuserfullname}</a>. If you need further assistance please forward this issue again to the platform support team.';
$string['issue_closed:subject'] = 'Issue closed';
$string['issue_reopen'] = 'Reopen issue';
$string['issue_responsibles:post'] = '<p>We are happy to inform you that your support request has been assigned to {$a->responsibles} from the {$a->sitename} support team!</p>

   <p>You will receive an answer to your question shortly. Please understand that some issues take longer to resolve and it might take a few days before we can provide you with a solution.</p>

   <p>You are receiving this email because you asked the atingi team for help via a support request. You can find all your request under {$a->supportforumname} on {$a->sitename}.</p>

   <p>We wish you a great learning experience!</p>

   <p>Your {$a->sitename} team</p>
';
$string['issue_responsibles:subject'] = 'Support request has been assigned';
$string['issue_revoke'] = 'Revoke this issue from higher support level';
$string['issue_revoke:error'] = 'Sorry, this issue could not be revoked from the higher support levels';
$string['issue_revoke:post'] = '<a href="{$a->wwwroot}/user/view.php?id={$a->fromuserid}">{$a->fromuserfullname}</a> revoked this issue from the higher support level';
$string['issue_revoke:subject'] = 'Supportissue revoked';
$string['issue_unwatch'] = 'Stop watching';
$string['issue_watch'] = 'Watch';
$string['issuereceived'] = '<p>Thank you for reaching out, your support request has been received.</p>

<p>You will receive an answer to your question shortly. Please understand that some issues take longer to resolve and it might take a few days before we can provide you with a solution.</p>
<p>You are receiving this email because you asked the team for help via a support request. You can find all your requests in the <a href="{$a->wwwroot}/mod/forum/view.php?id={$a->cmid}">support forum</a> on {$a->sitename}. </p>
<p>We wish you a great learning experience!</p>
<p>Your {$a->sitename} support team</p>';
$string['issuereceived:subject'] = 'Your support request has been received';
$string['issues'] = 'Issues';
$string['issues:assigned'] = 'Subscribed';
$string['issues:assigned:none'] = 'Currently you do not have any issue subscriptions';
$string['issues:closed'] = 'Closed issues';
$string['issues:current'] = 'My issues';
$string['issues:current:none'] = 'Seems you deserve a break - no issue left for you!';
$string['issues:other'] = 'Other issues';
$string['issues:show'] = 'Show Helpdesk issues';
$string['knowledge'] = 'Knowledge suggestions';
$string['knowledge:description'] = 'While a person types the subject of a request, the support form shows content that may already answer it.';
$string['knowledge:intro'] = 'Maybe one of these answers your question:';
$string['knowledge:moodledocs'] = 'Moodle documentation';
$string['knowledge:moodledocs:page'] = 'Documentation of the page you were on';
$string['knowledge:moodledocs:search'] = 'Search the Moodle documentation for "{$a}"';
$string['knowledgecourses'] = 'Knowledge base courses';
$string['knowledgecourses:description'] = 'The courses searched for answers, for example a course with FAQ pages, books or a glossary. Only what the person may see in these courses is suggested.';
$string['knowledgemoodledocs'] = 'Link the Moodle documentation';
$string['knowledgemoodledocs:description'] = 'Adds links to the Moodle documentation to the suggestions: the documentation of the page the request is filed from and a search for its subject. The links are opened by the browser of the person; the site does not contact the documentation itself.';
$string['knowledgesuggestions'] = 'Suggest knowledge while typing';
$string['knowledgesuggestions:description'] = 'Show suggestions from the knowledge base courses and the Moodle documentation below the subject of the support form.';
$string['label:2ndlevel'] = 'Platform support team';
$string['level'] = 'Level';
$string['level:first'] = 'First level, one course';
$string['level:second'] = 'Second level, the platform';
$string['mail_missing'] = 'Please enter a valid e-mail address, so that the support team can answer you.';
$string['messageprovider:aireply'] = 'AI replies that wait for review';
$string['messageprovider:helpdesk_issue'] = 'Helpdesk issue notifications';
$string['migrate'] = 'Migrate from eduSupport';
$string['migrate:alreadydone'] = 'The data of local_edusupport was migrated on {$a}.';
$string['migrate:apply'] = 'Migrate now';
$string['migrate:clidryrun'] = 'Nothing was changed. Use --run to migrate the data.';
$string['migrate:count:adhoctasks'] = 'Waiting reminders and mails';
$string['migrate:count:issues'] = 'Issues';
$string['migrate:count:preferences'] = 'Notification preferences of users';
$string['migrate:count:settings'] = 'Settings';
$string['migrate:count:subscriptions'] = 'Subscriptions to issues';
$string['migrate:count:supporters'] = 'Supporters';
$string['migrate:count:supportforums'] = 'Support forums';
$string['migrate:description'] = 'This copies all data of the plugin local_edusupport into Helpdesk: support forums, issues, supporters, subscriptions, settings, waiting reminders and the notification preferences of the users. The support team role and the guest ticket user are taken over, so that all role assignments and forum posts stay as they are. Afterwards local_edusupport no longer knows any support forum and therefore stays quiet; its issues, supporters and subscriptions are left untouched as a backup. Log entries and notifications already sent keep their reference to local_edusupport.';
$string['migrate:done'] = 'Migration finished: {$a} records were taken over from local_edusupport. Please uninstall local_edusupport now.';
$string['migrate:nosource'] = 'There are no tables of local_edusupport on this site, so there is nothing to migrate.';
$string['migrate:notempty'] = 'Helpdesk already contains data. The migration keeps the record ids and therefore only runs as long as Helpdesk has no support forums, issues, supporters or subscriptions.';
$string['migrate:records'] = 'Records';
$string['migrate:sourcetooold'] = 'Please upgrade local_edusupport to version 2.8.0 (2026091001) or later before you migrate.';
$string['migrate:uninstall'] = 'Uninstall local_edusupport';
$string['migrate:uninstallhint'] = 'As long as local_edusupport is installed it shows its own help button next to the one of Helpdesk. Uninstall it as soon as you have checked the migrated data. Uninstalling also removes its tables, which until then serve as a backup.';
$string['migrate:what'] = 'Data';
$string['missing_permission'] = 'Missing required permission';
$string['no_such_issue'] = 'This is not an open issue! You can navigate to the <a href="{$a->todiscussionurl}"><u>discussion page</u></a> or go <a href="{$a->toissuesurl}"><u>back to the issues overview</u></a>.';
$string['none'] = 'none chosen';
$string['overview'] = 'All support users';
$string['overview:description'] = 'Everybody who supports something on this platform: first level is assigned per course, second level is the platform wide team.';
$string['phonefield'] = 'disable phone field';
$string['phonefield:description'] = 'Deactivate phone field in the form for creating issues';
$string['platformteam:add'] = 'Add to the platform team';
$string['platformteam:add_help'] = 'Search people by name or e-mail address and choose one or more. They get the support role in all support forums and can be assigned issues forwarded to the platform team.';
$string['platformteam:addbutton'] = 'Add';
$string['platformteam:added'] = 'People added to the platform team: {$a}';
$string['platformteam:autoassignof'] = '{$a} can be assigned automatically';
$string['platformteam:description'] = 'The platform team answers the requests forwarded from the courses (second and third level support). The support of a single course is assigned in that course.';
$string['platformteam:empty'] = 'The platform team has no members yet.';
$string['platformteam:nobody'] = 'Nobody chosen';
$string['platformteam:supportlevelof'] = 'Supportlevel of {$a}';
$string['pluginname'] = 'AI Helpdesk';
$string['possiblemanagers'] = 'Possible managers';
$string['postmailinfolink'] = 'This is a copy of a message posted in {$a->coursename}.

To reply click on this link: {$a->replylink}';
$string['postto2ndlevel'] = 'Submit to platform support team';
$string['postto2ndlevel:description'] = 'Directly forward to the {$a->sitename}-Support!';
$string['predefined_subjects'] = 'Define predefined subjects here';
$string['predefined_subjects:description'] = 'When submitting a support request you can define a list of subjects to choose from instead of a text input field. Leave empty if you want to use text input. One subject per line if you want to provide predefined subjects';
$string['predefined_subjects_prefix'] = 'Enable prefix';
$string['predefined_subjects_prefix:description'] = 'Enable prefix (name can be changed in language customisation subject_prefix e.g. Other:)';
$string['prepage'] = 'Page before the support form';
$string['prepage:description'] = 'The text shown before the support form, for example answers to frequently asked questions.';
$string['priority'] = 'set priority';
$string['prioritylvl'] = 'enable priorities';
$string['prioritylvl:description'] = 'If enabled you can select priorities in the issues list';
$string['prioritylvl:high'] = 'high priority';
$string['prioritylvl:low'] = 'low priority';
$string['prioritylvl:mid'] = 'mid priority';
$string['privacy:export:aireplies'] = 'Replies of the AI assistant';
$string['privacy:export:dedicated'] = 'Support forums you are the dedicated supporter of';
$string['privacy:export:issues'] = 'Issues you are responsible for';
$string['privacy:export:subscriptions'] = 'Issues you follow';
$string['privacy:export:supporter'] = 'Where you are a support user';
$string['privacy:metadata:aireplies'] = 'Replies the AI assistant wrote to support requests';
$string['privacy:metadata:aireplies:message'] = 'The reply the AI assistant wrote';
$string['privacy:metadata:aireplies:postid'] = 'The post the reply answers';
$string['privacy:metadata:aireplies:reviewerid'] = 'The supporter who posted or discarded the reply';
$string['privacy:metadata:aireplies:status'] = 'Whether the reply waits for review, was posted or discarded';
$string['privacy:metadata:aireplies:timereviewed'] = 'When the reply was posted or discarded by a supporter';
$string['privacy:metadata:aireplies:userid'] = 'The person who asked';
$string['privacy:metadata:coreai'] = 'The AI assistant sends the subject and text of a support request, the conversation in its discussion and the knowledge found for it to the AI subsystem, which passes it on to the AI provider of the site.';
$string['privacy:metadata:helpdesk:accountmanager'] = 'The account manager responsible for the issue';
$string['privacy:metadata:helpdesk:autoassign'] = 'Whether requests can be passed on to the person automatically';
$string['privacy:metadata:helpdesk:courseid'] = 'The course the person supports';
$string['privacy:metadata:helpdesk:currentsupporter'] = 'The person the issue is currently assigned to';
$string['privacy:metadata:helpdesk:dedicatedsupporter'] = 'The person who receives the requests of this support forum first';
$string['privacy:metadata:helpdesk:discussionid'] = 'The forum discussion of the issue';
$string['privacy:metadata:helpdesk:email'] = 'The mail address given with the ticket';
$string['privacy:metadata:helpdesk:forumid'] = 'The forum used as support forum';
$string['privacy:metadata:helpdesk:guesttickets'] = 'The mail address a person who is not logged in wants the answers to a ticket sent to. It belongs to no user account.';
$string['privacy:metadata:helpdesk:holidaymode'] = 'Until when the person is away';
$string['privacy:metadata:helpdesk:issueid'] = 'The issue';
$string['privacy:metadata:helpdesk:issues'] = 'Support issues and who handles them';
$string['privacy:metadata:helpdesk:priority'] = 'The priority of the issue';
$string['privacy:metadata:helpdesk:status'] = 'The status of the issue';
$string['privacy:metadata:helpdesk:subscr'] = 'Issues a person follows';
$string['privacy:metadata:helpdesk:supporters'] = 'People who give support, for a course or for the whole platform';
$string['privacy:metadata:helpdesk:supportforums'] = 'Forums used for support requests';
$string['privacy:metadata:helpdesk:supportlevel'] = 'The label chosen for the support role';
$string['privacy:metadata:helpdesk:timecreated'] = 'When the issue was created';
$string['privacy:metadata:helpdesk:timemodified'] = 'When the issue was last changed';
$string['privacy:metadata:helpdesk:userid'] = 'The person';
$string['report:aireplies'] = 'Replies of the AI assistant';
$string['report:aireply'] = 'AI reply';
$string['report:aireplystatus:discarded'] = 'Discarded';
$string['report:aireplystatus:failed'] = 'Failed';
$string['report:aireplystatus:outdated'] = 'Not used';
$string['report:aireplystatus:pending'] = 'Waiting for review';
$string['report:aireplystatus:posted'] = 'Posted';
$string['report:aireplystatus:queued'] = 'Being written';
$string['report:author'] = 'Author';
$string['report:confident'] = 'AI sure';
$string['report:created'] = 'Posted';
$string['report:engine:coreai'] = 'Moodle AI subsystem';
$string['report:engine:wizard'] = 'Wizard';
$string['report:error'] = 'Error';
$string['report:firstreplier'] = 'First answer by';
$string['report:firstreplybyai'] = 'First answer by the AI assistant';
$string['report:forum'] = 'Support forum';
$string['report:message'] = 'Message';
$string['report:post'] = 'Post';
$string['report:posts'] = 'Posts of support requests';
$string['report:priority'] = 'Priority';
$string['report:replies'] = 'Replies';
$string['report:request'] = 'Support request';
$string['report:requester'] = 'Person who asked';
$string['report:requestid'] = 'Request ID';
$string['report:requests'] = 'Support requests';
$string['report:resolutiontime'] = 'Time to close';
$string['report:responsetime'] = 'Time to first answer';
$string['report:reviewer'] = 'Reviewer';
$string['report:reviewtime'] = 'Time to review';
$string['report:subjectwithlink'] = 'Subject with link';
$string['report:supporter'] = 'Current supporter';
$string['report:timeclosed'] = 'Closed';
$string['report:timecreated'] = 'Filed';
$string['report:timefirstreply'] = 'First answer';
$string['report:timeforwarded'] = 'Forwarded to the platform team';
$string['report:timereviewed'] = 'Reviewed';
$string['report:writtenby'] = 'Written by';
$string['reports'] = 'Reports';
$string['requestbymail'] = 'There is no support forum for you, so your request is sent by e-mail to the support team, which answers by e-mail.';
$string['requestemail'] = 'E-mail address for requests';
$string['requestemail:description'] = 'Requests of people who cannot reach any support forum are sent by e-mail to this address. If it is empty, they go to the support contact of the site, currently {$a}.';
$string['rolename'] = 'rolename';
$string['rolename:description'] = 'rolename for the supporters (e.g. teacher instead of editingtecher or customrole)';
$string['scope'] = 'Supports';
$string['scope:platform'] = 'The whole platform';
$string['screenshot'] = 'Post screenshot';
$string['screenshot:invalid'] = 'The screenshot is not a picture that can be attached (PNG, JPEG, GIF or WebP).';
$string['screenshot:toobig'] = 'The screenshot is too big. At most {$a} can be attached.';
$string['screenshot:upload:failed'] = 'Preparation of file failed!';
$string['screenshot:upload:successful'] = 'File has been successfully prepared for uploading!';
$string['seedfirstlevel'] = 'Fill first level support from course rights';
$string['seedfirstlevel:apply'] = 'Assign {$a} people';
$string['seedfirstlevel:assigned'] = 'Assigned';
$string['seedfirstlevel:description'] = 'First level support used to be whoever could edit the support course. It is assigned explicitly now, per course. This fills in the people who would have counted under the old rule and meet the current one: enrolled, able to start a discussion and able to see hidden activities. It only adds, so an assignment somebody made on purpose is never taken away, and running it twice changes nothing.';
$string['seedfirstlevel:done'] = '{$a} people were assigned.';
$string['seedfirstlevel:eligible'] = 'Eligible';
$string['seedfirstlevel:nocourses'] = 'No course holds a support forum yet.';
$string['seedfirstlevel:nothingtodo'] = 'Every eligible person is already assigned.';
$string['seedfirstlevel:toadd'] = 'Would be added';
$string['select_subject'] = 'Please select a subject';
$string['sendissueclosed'] = 'Send e-mail when issue is closed';
$string['sendissueclosed:description'] = 'Notify the user via emails when the issue is closed. In any case, the "issue is closed message" will be posted in the support forum';
$string['sendmsgonset2ndlvl'] = 'Send a message to user when 2nd level support user is assigned';
$string['sendmsgonset2ndlvl:description'] = 'Send a email to the user when whenever a support user is assigend or changed';
$string['sendoriginalrequest'] = 'Send the original support request to user';
$string['sendoriginalrequest:description'] = 'Send the forum post of the support request to the user who requested support';
$string['sendrequestreceived'] = 'Send e-mail notification that the request has been received';
$string['sendrequestreceived:description'] = 'An e-mail is sent to the user submitting a support request. The e-mail confirms the receipt of the request but is not part of the ticket specific thread in the support forum';
$string['sendsupporterassignments'] = 'Send support user assignments to the user';
$string['sendsupporterassignments:description'] = 'Notify the user via emails when a support user has been assigned to the request. Everytime someone new is assigned an email is sent';
$string['setaccountmanager'] = 'Set Account managers';
$string['setup:banner'] = 'AI Helpdesk is not set up yet: there is no support forum, so requests are sent by e-mail to {$a->email} and do not appear in the issue list. <a href="{$a->url}">See what is missing</a>.';
$string['setup:centralforumgone'] = 'The central support forum is no longer a support forum. The requests of people who are not enrolled in a course with a support forum are sent by e-mail to {$a}.';
$string['setup:centralforumgroups'] = 'The central support forum is not in the group mode "Separate groups", so everybody who files a request can read the requests of everybody else.';
$string['setup:checkname'] = 'Setup of AI Helpdesk';
$string['setup:editforum'] = 'Edit the settings of {$a}';
$string['setup:incomplete'] = 'AI Helpdesk is set up, but something needs a look.';
$string['setup:noaiengine'] = 'The AI assistant is on, but its engine cannot write texts, so it writes no replies. Enable an AI provider that can generate text.';
$string['setup:noassignable'] = 'Nobody in the platform team can be assigned automatically. Requests forwarded to the platform team wait in the issue list until somebody takes them over.';
$string['setup:nocentralforum'] = 'There is no central support forum. Only people enrolled in a course with a support forum file their requests there; the requests of everybody else are sent by e-mail to {$a}.';
$string['setup:nofirstlevel'] = 'These support courses have no first level support, so their requests go straight to the platform team:';
$string['setup:noplatformteam'] = 'Nobody is in the platform team. Requests forwarded to the platform team are assigned to nobody, and only site administrators see them in the issue list.';
$string['setup:nosupportforum'] = 'There is no support forum yet. Requests are sent by e-mail to {$a->email} and do not appear in the issue list. To change that, open a course with a forum and choose "{$a->menu}" in its "More" menu.';
$string['setup:notsetup'] = 'AI Helpdesk is not set up yet.';
$string['setup:notsetup:admin'] = 'AI Helpdesk is not set up yet: see what is missing.';
$string['setup:ok'] = 'AI Helpdesk is set up.';
$string['setup:title'] = 'Setup';
$string['showresponsibles'] = 'Show the support contacts to the person filing a request';
$string['showresponsibles:description'] = 'After a support request has been submitted, show who is going to look after it - by name, in the confirmation dialogue and in an automatic post in the ticket. Turn this off if the support contacts of a course should stay unnamed. Supporters are notified about new tickets either way.';
$string['spamprotection:exception'] = 'Sorry, maximum amount of issues exceeded. Try again in a few minutes.';
$string['spamprotection:limit'] = 'Spamprotection > limit';
$string['spamprotection:limit:description'] = 'The maximum amount of created issues within time range.';
$string['spamprotection:threshold'] = 'Spamprotection > minutes';
$string['spamprotection:threshold:description'] = 'The time range that is used to protect from spam.';
$string['startedby'] = 'Started by';

// phpcs:ignore Squiz.PHP.CommentedOutCode.Found
$string['status'] = 'Status';
$string['status:awaitingsupportaction'] = 'Awaiting support action';
$string['status:awaitinguserreply'] = 'Awaiting user reply';
$string['status:closed'] = 'Closed';
$string['status:notstarted'] = 'Not yet started';
$string['status:ongoing'] = 'Ongoing';
$string['subject'] = 'Subject';
$string['subject_missing'] = 'Missing subject';
$string['subject_prefix'] = 'Support request with following topic: ';
$string['supportadded'] = "Supportuser added";
$string['supportchanged'] = "Supportuser changed";
$string['supportdeleted'] = "Supportuser deleted";
$string['supporters'] = 'Supporters';
$string['supportforum:central:disable'] = 'disable';
$string['supportforum:central:enable'] = 'enable';
$string['supportforum:choose'] = 'Choose forums for Helpdesk';
$string['supportforum:disable'] = 'disable';
$string['supportforum:enable'] = 'enable';
$string['supportlevel'] = 'Supportlevel';
$string['supportlevel_help'] = 'Leave empty for the 2nd level: these members are also subscribed to the issues nobody is responsible for when they join. A label such as "Technical" or "Pedagogy" makes the person 3rd level support with that label, so that the 2nd level knows to whom to forward special issues.';
$string['supportteamrole:description'] = 'Members of the helpdesk support team. Helpdesk assigns this role in the support forums to the people who support them.';
$string['supportteamrole:name'] = 'Helpdesk Team';
$string['timebeforereminder'] = 'Time between last statusupdate and reminder';
$string['to_group'] = 'To';
$string['toggle'] = 'Course Supportforum';
$string['toggle:central'] = 'Central Supportforum';
$string['tooltiptext'] = 'Support';
$string['trackhost'] = 'Track host';
$string['trackhost:description'] = 'Big moodle sites may use an architecture with multiple webhosts. If you enable this option, helpdesk will add the hostname of the used webhost to the issue.';
$string['userlinks'] = 'enable userlinks';
$string['userlinks:description'] = 'show userlinks in issues list';
$string['webhost'] = 'Host';
$string['weburl'] = 'URL';
