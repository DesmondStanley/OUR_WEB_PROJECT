<?php
/** seed.php - the first administrator and sample content for demonstrations. */

function seed(PDO $pdo): void
{
    $insert = function (string $table, array $row) use ($pdo): int {
        $cols = implode(', ', array_keys($row));
        $marks = implode(', ', array_fill(0, count($row), '?'));
        $pdo->prepare("INSERT INTO $table ($cols) VALUES ($marks)")->execute(array_values($row));
        return (int) $pdo->lastInsertId();
    };
    $ago = fn(int $days) => date('Y-m-d H:i:s', strtotime("-$days days"));
    $ahead = fn(int $days, string $time) => date('Y-m-d', strtotime("+$days days")) . " $time:00";

    // An administrator is always needed. If the email already exists, promote it.
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $check->execute([ADMIN_EMAIL]);
    if ($id = $check->fetchColumn()) {
        $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$id]);
    } else {
        $insert('users', [
            'full_name' => 'Site Administrator', 'email' => ADMIN_EMAIL,
            'password_hash' => password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT),
            'role' => 'admin', 'headline' => 'Platform administrator', 'created_at' => $ago(160),
        ]);
    }

    if (!DEMO_DATA) return;

    // ---- Sample members (fictional). Demo password: Member@2026 ----
    $hash = password_hash('Member@2026', PASSWORD_DEFAULT);
    $people = [
        // name, email, headline, location, interests, mentor, joined (days ago), last seen
        ['Aminata Demo', 'aminata@example.com', 'Django developer and mentor', 'Freetown', 'Python,Django,Databases', 1, 150, 1],
        ['Fatmata Demo', 'fatmata@example.com', 'Front-end developer and mentor', 'Bo', 'HTML & CSS,JavaScript,UI/UX Design', 1, 120, 3],
        ['Mariama Demo', 'mariama@example.com', 'Learning Python', 'Freetown', 'Python,Django,Git & GitHub', 0, 85, 2],
        ['Isatu Demo', 'isatu@example.com', 'Aspiring UI designer', 'Makeni', 'UI/UX Design,HTML & CSS', 0, 55, 6],
        ['Hawa Demo', 'hawa@example.com', 'Computer science student', 'Kenema', 'Databases,Python,Career', 0, 25, 12],
        ['Kadiatu Demo', 'kadiatu@example.com', 'New to programming', 'Freetown', 'HTML & CSS,Python', 0, 6, 1],
    ];
    $ids = [];
    foreach ($people as [$name, $email, $headline, $location, $interests, $mentor, $joined, $seen]) {
        $ids[] = $insert('users', [
            'full_name' => $name, 'email' => $email, 'password_hash' => $hash,
            'headline' => $headline, 'location' => $location, 'interests' => $interests,
            'bio' => 'This is a sample profile used to demonstrate the platform.',
            'is_mentor' => $mentor, 'created_at' => $ago($joined), 'last_login' => $ago($seen),
        ]);
    }
    [$aminata, $fatmata, $mariama, $isatu, $hawa, $kadiatu] = $ids;

    // ---- Events: past ones have attendance, future ones are open ----
    $events = [
        ['Python Foundations Workshop', 'Workshop', 'Python', 'Variables, lists, loops and functions, practised in pairs. No experience needed.', 'Community Lab, Freetown', $ago(40), 30],
        ['Git and GitHub Clinic', 'Training', 'Git & GitHub', 'Create your first repository, commit your work and open a pull request.', 'Online', $ago(14), 40],
        ['Build Your First Django Blog', 'Workshop', 'Django', 'A full-day, beginner-friendly build: models, views, templates and deployment. Bring a laptop.', 'Community Lab, Freetown', $ahead(9, '09:00'), 25],
        ['Responsive Design with CSS', 'Training', 'HTML & CSS', 'Flexbox, grid and mobile-first layouts through short exercises.', 'Online', $ahead(16, '17:00'), 40],
        ['Women in Tech Meetup', 'Meetup', 'Career', 'Lightning talks, portfolio feedback and time to meet mentors.', 'Innovation Hub, Freetown', $ahead(24, '14:00'), 60],
        ['Database Design Basics', 'Workshop', 'Databases', 'Tables, relationships and writing your first SQL queries.', 'Community Lab, Bo', $ahead(33, '10:00'), 20],
    ];
    $eventIds = [];
    foreach ($events as [$title, $type, $topic, $desc, $place, $when, $cap]) {
        $eventIds[] = $insert('events', [
            'title' => $title, 'type' => $type, 'topic' => $topic, 'description' => $desc,
            'location' => $place, 'starts_at' => $when, 'capacity' => $cap, 'created_at' => $ago(60),
        ]);
    }
    $signups = [
        0 => [[$mariama, 1], [$isatu, 1], [$fatmata, 1], [$aminata, 1]],
        1 => [[$mariama, 1], [$hawa, 0], [$aminata, 1]],
        2 => [[$mariama, 0], [$hawa, 0], [$kadiatu, 0], [$aminata, 0]],
        3 => [[$isatu, 0], [$kadiatu, 0]],
        4 => [[$mariama, 0], [$isatu, 0], [$fatmata, 0]],
    ];
    foreach ($signups as $i => $list) {
        foreach ($list as [$user, $attended]) {
            $insert('registrations', [
                'event_id' => $eventIds[$i], 'user_id' => $user, 'attended' => $attended,
                'registered_at' => $ago($i === 0 ? 45 : ($i === 1 ? 20 : 4)),
            ]);
        }
    }

    // ---- Learning resources ----
    $resources = [
        ['Python in 20 Minutes', 'Tutorial', 'Python', 'Beginner', 20, 'Variables, lists, loops and functions with small examples.',
         "## Variables\nA variable is a name for a value.\n\n```\nname = \"Mariama\"\nage = 21\nprint(name, age)\n```\n\n## Lists and loops\n```\nskills = [\"Python\", \"HTML\", \"Git\"]\nfor skill in skills:\n    print(skill)\n```\n\n## Functions\n```\ndef greet(person):\n    return f\"Hello, {person}!\"\n```\n\n## Try it\n- Write a function that adds two numbers\n- Print every item in a list of your favourite foods", 'https://docs.python.org/3/tutorial/'],
        ['Your First Django Project', 'Tutorial', 'Django', 'Beginner', 30, 'Install Django, start a project and see it running in the browser.',
         "## Set up\nCreate a virtual environment so each project keeps its own packages.\n\n```\npython -m venv venv\nsource venv/bin/activate   # Windows: venv\\Scripts\\activate\npip install django\n```\n\n## Create the project\n```\ndjango-admin startproject mysite .\npython manage.py migrate\npython manage.py runserver\n```\n\nOpen http://127.0.0.1:8000 in your browser.\n\n## Key ideas\n- A project holds settings and URLs\n- An app is one feature of the project\n- Models describe your data", 'https://tutorial.djangogirls.org/'],
        ['HTML Page Structure', 'Guide', 'HTML & CSS', 'Beginner', 15, 'The building blocks of every web page, using meaningful tags.',
         "## A minimal page\n```\n<!DOCTYPE html>\n<html lang=\"en\">\n<head><title>My page</title></head>\n<body>\n  <header>...</header>\n  <main><h1>Hello</h1></main>\n  <footer>...</footer>\n</body>\n</html>\n```\n\n## Good habits\n- Use one h1 per page\n- Add alt text to images\n- Give every form field a label", 'https://developer.mozilla.org/en-US/docs/Learn'],
        ['CSS Flexbox and Grid', 'Reference', 'HTML & CSS', 'Intermediate', 20, 'When to use each layout tool, with copy-ready snippets.',
         "## Flexbox: one direction\n```\n.row { display: flex; gap: 1rem; align-items: center; }\n```\n\n## Grid: rows and columns\n```\n.cards {\n  display: grid;\n  gap: 1rem;\n  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));\n}\n```", 'https://developer.mozilla.org/en-US/docs/Web/CSS'],
        ['JavaScript and the DOM', 'Tutorial', 'JavaScript', 'Beginner', 25, 'Make a page respond to clicks and typing.',
         "## Select and change\n```\nconst title = document.querySelector('h1');\ntitle.textContent = 'Updated!';\n```\n\n## Listen for events\n```\ndocument.querySelector('button')\n  .addEventListener('click', () => alert('Clicked'));\n```", 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide'],
        ['SQL Essentials', 'Guide', 'Databases', 'Beginner', 20, 'Read, add, change and remove data safely.',
         "## The four basics\n```\nSELECT name FROM members WHERE city = 'Bo';\nINSERT INTO members (name, city) VALUES ('Hawa', 'Kenema');\nUPDATE members SET city = 'Makeni' WHERE id = 3;\nDELETE FROM members WHERE id = 3;\n```\n\n## Stay safe\nIn application code, always use prepared statements so user input is never run as SQL.", 'https://www.sqlite.org/lang.html'],
        ['Git Daily Workflow', 'Reference', 'Git & GitHub', 'Beginner', 10, 'The handful of commands you will use every day.',
         "## Save your work\n```\ngit status\ngit add .\ngit commit -m \"Describe the change\"\ngit push\n```\n\n## Branches\n```\ngit switch -c my-feature\n```", 'https://git-scm.com/doc'],
        ['Design a Clean Interface', 'Guide', 'UI/UX Design', 'Beginner', 15, 'Spacing, contrast and hierarchy that make screens easy to use.',
         "## Four principles\n- Consistent spacing groups related things\n- Strong contrast keeps text readable\n- One primary action per screen\n- Feedback after every action\n\n## Check your work\nTry the page on a phone and using only the keyboard.", ''],
        ['Portfolio Project: Personal Site', 'Project', 'Career', 'Intermediate', 60, 'Plan, build and publish a site that shows your work.',
         "## Brief\nBuild a three-page site: About, Projects and Contact.\n\n## Checklist\n- Works on phones and laptops\n- Describes at least two projects\n- Source code is on GitHub\n- Published at a public address", ''],
    ];
    $resourceIds = [];
    foreach ($resources as $i => [$title, $type, $topic, $level, $minutes, $summary, $body, $url]) {
        $resourceIds[] = $insert('resources', compact('title', 'type', 'topic', 'level', 'minutes', 'summary', 'body', 'url')
            + ['created_at' => $ago(50 - $i)]);
    }
    foreach ([[$mariama, 0, 1], [$mariama, 6, 1], [$mariama, 1, 0], [$isatu, 7, 1], [$isatu, 2, 1], [$hawa, 5, 0], [$aminata, 1, 1], [$kadiatu, 2, 0]] as [$u, $r, $done]) {
        $insert('progress', ['user_id' => $u, 'resource_id' => $resourceIds[$r], 'completed' => $done, 'updated_at' => $ago(3)]);
    }

    // ---- Forum ----
    $posts = [
        [$aminata, 'Welcome! Introduce yourself here', 'General', "Tell us your name, where you are based and one thing you want to learn this year.", 1, 20, [[$mariama, 'Hello everyone, I am Mariama and I want to build my first Django app.'], [$kadiatu, 'Hi! I am just starting out and happy to be here.']]],
        [$mariama, 'Why does runserver say the port is in use?', 'Help', "I closed my terminal and now python manage.py runserver says the port is already in use. What should I do?", 0, 5, [[$aminata, 'The old server is probably still running. Try another port: python manage.py runserver 8001']]],
        [$isatu, 'My first landing page design', 'Showcase', "I redesigned a landing page this week using a simple grid. Feedback on spacing is welcome.", 0, 2, [[$fatmata, 'Lovely start. Try giving the headline more room to breathe.']]],
        [$hawa, 'Tips for finding an internship?', 'Careers', "What helped you get your first technical internship?", 0, 1, []],
    ];
    foreach ($posts as [$u, $title, $cat, $body, $pin, $days, $replies]) {
        $postId = $insert('posts', ['user_id' => $u, 'title' => $title, 'category' => $cat, 'body' => $body, 'pinned' => $pin, 'created_at' => $ago($days)]);
        foreach ($replies as [$ru, $text]) {
            $insert('replies', ['post_id' => $postId, 'user_id' => $ru, 'body' => $text, 'created_at' => $ago(max(0, $days - 1))]);
        }
    }

    // ---- Mentorship and activity ----
    $m = $insert('mentorships', ['mentor_id' => $aminata, 'mentee_id' => $mariama, 'goal' => 'I would like guidance while building my first Django project.', 'status' => 'accepted', 'created_at' => $ago(18)]);
    $insert('messages', ['mentorship_id' => $m, 'user_id' => $aminata, 'body' => 'Happy to help. Start with the models and share your repository when ready.', 'created_at' => $ago(17)]);
    $insert('mentorships', ['mentor_id' => $fatmata, 'mentee_id' => $isatu, 'goal' => 'I want feedback on my design portfolio.', 'status' => 'pending', 'created_at' => $ago(2)]);

    foreach ([[$mariama, 'Completed "Git Daily Workflow"', 3], [$mariama, 'Registered for "Build Your First Django Blog"', 4], [$mariama, 'Started a discussion', 5], [$isatu, 'Started a discussion', 2], [$kadiatu, 'Joined the community', 6], [$hawa, 'Joined the community', 25]] as [$u, $action, $days]) {
        $insert('activity', ['user_id' => $u, 'action' => $action, 'created_at' => $ago($days)]);
    }
}
