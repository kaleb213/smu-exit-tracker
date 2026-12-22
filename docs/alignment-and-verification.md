# Alignment and verification

The application implements the proposal's three roles and five subsystems. MVC controllers coordinate requests, services implement shared rules, models access relational storage, and PHP views render the interface.

## Changes

- Selected question snapshots preserve the exact exam set and answer key for new attempts.
- Mock answers are saved before the deadline and finalized consistently with completed attempts.
- Request methods and CSRF checks protect state-changing routes.
- Background presence requests do not extend inactivity time.
- Instructors review and approve or reject questions for assigned subjects. Review decisions are logged.
- Approved student IDs control new registration. Existing accounts retain their records when deactivated.
- Readiness, trend and CSV weakest-subject reporting were corrected.

## Database design

The implemented tables are users, subjects, topics, questions, exam_sessions, session_answers, user_goals, settings, exam_session_questions, approved_students, instructor_subjects and question_reviews. A user has many exam sessions; a session has many selected questions and answers. Subjects contain topics, which contain questions. Instructor subject assignments connect users to subjects.

## Verification

See [Final alignment audit](final-alignment-audit.md) for the latest MariaDB, HTTP, workflow, syntax and pagination checks and the remaining acceptance work.

## Remaining acceptance checks

- Import the MySQL schema and seed on XAMPP and test all three roles.
- Verify registration approval, instructor review and account deactivation.
- Test browser autosave, timeout, interruption and mobile navigation.
- Measure the proposal's 3-second response target with 50 concurrent users.
- Conduct first-time student and instructor usability tests against the proposal's targets.
- Configure and verify HTTPS in the actual deployment.
- Validate question content against the relevant official syllabus with instructors.
- Update the proposal's logical ER and class diagrams to include the implemented tables and permissions.

The original proposal contains conflicting descriptions of instructor editing permissions. This revision gives assigned instructors review and validation rights while administrators retain content editing rights.
