# Exit exam practice question bank

The bank contains 4,800 generated practice questions, 300 for each of the 16 courses in the supplied course list. Each question has four choices, an answer and an explanation. The bank combines concept matching and short applied exercises. Some questions use related concepts or parameterized variants, so instructors should review and refine the material against the official syllabus before high-stakes use.

The questions are enabled for practice immediately. This is not a record of instructor approval. The original 100 seed questions and existing records are preserved.

## Course names

| Photo course | Project subject |
| --- | --- |
| Internet Programming I, II | Internet Programming I, II |
| Fundamentals Databases | Database Systems |
| Advanced Databases | Advanced Databases |
| Programming Fundamentals I & II | Programming Fundamentals I & II |
| Object Oriented Programming | Object Oriented Programming |
| Introduction to Algorithm | Introduction to Algorithm |
| Data Structure & Algorithm | Data Structures & Algorithms |
| Compiler Design | Compiler Design |
| Automata and Complexity Theory | Automata and Complexity Theory |
| Operating System | Operating Systems |
| Network and System Administration | Network and System Administration |
| Data Communication and Networking | Computer Networks |
| Software Engineering | Software Engineering |
| Introduction to Artificial Intelligence | Introduction to Artificial Intelligence |
| Computer Organization and Architecture | Computer Organization and Architecture |
| Computer and Network Security | Computer and Network Security |

## Installation

For a fresh installation, import schema.sql, seed_questions.sql and then exit_exam_4800.sql into the project database. For an existing installation, back up the database and import only exit_exam_4800.sql into the selected project database. The import preserves existing questions and skips matching question text in the same topic on repeat imports.

The installed XAMPP database has already received the bank. Students can choose a subject and topic in Practice. Mock exams draw from the full enabled bank. Administrators can assign instructors to the new subjects under Registration & Assignments.

The SQL uses temporary tables and requires permission to create them. Keep the whole import in one phpMyAdmin session. If an import exceeds local PHP limits, use the MySQL command-line client to import the SQL into the selected database.
