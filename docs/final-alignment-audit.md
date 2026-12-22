# Final alignment and verification

## Scope

Compared the senior project with the supplied Web-Based Exit Exam Preparation and Progress Tracker proposal. The working application uses PHP MVC, MySQL/MariaDB, HTML, CSS and JavaScript.

## Requirement coverage

| Proposal area | Implementation | Assessment |
| --- | --- | --- |
| Student access | Approved IDs such as RCD/0253/2015, registration, login, profile and logout | Implemented and tested |
| Practice engine | Subject and topic selection, randomized validated questions, immediate feedback and scoring | Implemented and tested |
| Mock examination | Timed exams, saved answers, server-side deadline, submission and expiry | Implemented and tested for saving and expiry |
| Progress tracking | Attempt history, readiness calculation, goals, trends and result review | Implemented; core pages and result access tested |
| Question bank | Admin management and assigned instructor review with recorded decisions | Implemented; review and access checks tested |
| Reporting | Instructor dashboards, weak topics, student performance and CSV export | Implemented and tested, including paginated lists |
| Access control | Role restrictions, CSRF checks and protected write routes | Implemented and tested on representative routes |
| Data integrity | Question snapshots, foreign keys, protected deletion and preserved deactivated accounts | Implemented; snapshots and deletion guard reviewed |
| Usability and responsiveness | Responsive interface and lightweight background images | Implemented; real browser and device acceptance testing remains |
| Performance and availability | Local HTTP page responses checked | The proposal's 50-user and 3-second targets still require a representative load test |
| Security and deployment | Password hashing and session controls; idle timeout configured for 30 minutes | Production HTTPS and deployment configuration still require verification |
| Evaluation | Automated checks and local database testing | Formal student/instructor usability tests and syllabus review remain |

## Verification performed

- PHP syntax checked across 95 files and JavaScript syntax checked across 7 files.
- Imported the schema and seed into a separate MariaDB database. The live project database was not used for these tests.
- Passed 43 workflow checks covering the three roles, registration approval, authorization, CSRF, practice scoring, mock saving and expiry, review, settings and logout.
- Tested instructor student and question pagination with additional test records and checked CSV export.
- Tested real local HTTP login, nine role-specific pages and static assets using a temporary PHP server. Observed page responses of 9–42 ms in this small local test. These measurements do not establish concurrent-user performance.
- The installed SQLite regression suite passed 9 checks after cleanup. Installed Apache returned 200 for the public site and assets and 403 for private project files.
- Removed eight unused legacy source and SQL files after saving a rollback archive. Protected private directories from direct web access.
- Fixed premature access to in-progress results, protected referenced questions from deletion, validated question inputs, improved CSV handling and added pagination to instructor lists.

## Differences and remaining work

The proposal contains differing descriptions of instructor editing rights. The application lets instructors validate questions for assigned subjects and administrators edit the bank. The proposal's conceptual diagrams should be updated to include question snapshots, approved student IDs, instructor assignments and review records.

Before a formal deployment, verify HTTPS, test browser behavior and mobile layouts on target devices, run a representative 50-user load test, and conduct the proposal's usability and syllabus reviews. Existing pre-snapshot attempts may lack the saved question detail available for new attempts. Back up the database before applying any migration to an existing installation.
