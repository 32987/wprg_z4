<?php

date_default_timezone_set('Europe/Warsaw');
session_start();

$filename = "tasks.json";
$upload_dir = "uploads";

if (!is_dir($upload_dir)) {
    mkdir("./".$upload_dir, 0755, true);
}

function clear_tasks_file($filename) {
    if (file_exists($filename)) {
        unlink($filename);
    }
    file_put_contents($filename, "");
}
function load_tasks_from_file($filename) {
    if (file_exists($filename)) {
        $_SESSION["tasks"] = json_decode(file_get_contents($filename), true);
    }
}
function save_tasks_to_file(string $filename) {
    file_put_contents($filename, json_encode($_SESSION["tasks"], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
load_tasks_from_file($filename);

$errors = [];
$message = "";
$messageColor = "";
$messageLocation = "";


if (!isset($_SESSION["tasks"])) {
    $_SESSION["tasks"] = [];
}

if (isset($_POST["download_file"])) {
    $path = $_POST["downloaded_file_name"];
    if (!file_exists($path)) {
        $message = "Plik nie istnieje.";
        $messageColor = "red";
        $messageLocation = "top";
    } else {
        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=$path");
        header("Content-Length: " . filesize($path));

        readfile($path);
    }
}

if (isset($_POST["delete_task"])) {
    $index = (int)($_POST["deleted_task_index"] ?? -1);
    $att = ($_POST["deleted_task_attachment"] ?? "");
    if (isset($_SESSION["tasks"][$index])) {
        if ($att === "") {
            array_splice($_SESSION["tasks"], $index, 1);

            clear_tasks_file($filename);
            save_tasks_to_file($filename);

            $message = "Zadanie usunięto pomyślnie.";
            $messageColor = "blue";
            $messageLocation = "task_list";
        } else if (file_exists($att)) {
            array_splice($_SESSION["tasks"], $index, 1);

            clear_tasks_file($filename);
            save_tasks_to_file($filename);

            unlink($att);

            $message = "Zadanie usunięto pomyślnie.";
            $messageColor = "blue";
            $messageLocation = "task_list";
        } else {
            array_splice($_SESSION["tasks"], $index, 1);

            clear_tasks_file($filename);
            save_tasks_to_file($filename);

            $message = "Zadanie usunięto pomyślnie. Załącznik nie został odnaleziony.";
            $messageColor = "blue";
            $messageLocation = "task_list";
        }
    } else {
        $message = "Błąd: zadanie nie zostało odnalezione.";
        $messageColor = "red";
        $messageLocation = "task_list";
    }
}
if (isset($_POST["clear_all_tasks"])) {
    $_SESSION["tasks"] = [];

    clear_tasks_file($filename);

    foreach (scandir("./".$upload_dir) as $file) {
        if ($file !== "." && $file !== ".." && file_exists("./".$upload_dir."/".$file)) {
            unlink("./".$upload_dir."/".$file);
        }
    }

    $message = "Lista zadań została wyczyszczona.";
    $messageColor = "blue";
    $messageLocation = "task_list";
}

$overdueAmount = 0;

if (isset($_POST["submit-button"])) {

    $title = trim($_POST['title'] ?? "");
    $category = $_POST['category'] ?? "";
    $description = trim($_POST['description'] ?? "");
    $priority = $_POST['priority'] ?? "";
    $status = $_POST['status'] ?? "";
    $date = $_POST['date'] ?? "";
    $time = $_POST['time'] ?? "";
    $location = trim($_POST['location'] ?? "");
    $person = trim($_POST['person'] ?? "");
    $resources = isset($_POST['resources']) ? (array)$_POST['resources'] : [];

    if ($title === "") {
        $errors[] = "Brak tytułu.";
    }
    if ($category === "") {
        $errors[] = "Kategoria nie została podana.";
    }
    if ($priority === "") {
        $errors[] = "Priorytet nie został sprecyzowany.";
    }
    if ($date === "") {
        $errors[] = "Brak daty.";
    }

    if (empty($errors)) {
        $file_path = "";
        if ($_FILES["attachment"]["error"] === UPLOAD_ERR_OK) {
            $file_path = htmlspecialchars(trim($upload_dir."/".time()."_".uniqid()."_".basename($_FILES['attachment']['name'])));
            move_uploaded_file($_FILES['attachment']['tmp_name'], $file_path);
        }

        $_SESSION["tasks"][] = [
            "title" => $title,
            "category" => $category,
            "description" => $description,
            "priority" => $priority,
            "status" => $status,
            "date" => $date,
            "time" => $time,
            "location" => $location,
            "person" => $person,
            "resources" => $resources,
            "created_at" => time(),
            "file_path" => $file_path,
        ];

        $message = "Zadanie (".htmlspecialchars($title).") zostało dodane pomyślnie.";
        $messageColor = "green";
        $messageLocation = "top";
        $_POST = [];

        save_tasks_to_file($filename);
    } else {
        $messageColor = "red";
        $messageLocation = "top";
    }
}

$stats = ["priority" => [], "status" => []];
foreach ($_SESSION["tasks"] as $task) {
    if (isset($task["priority"])) {
        if (!isset($stats["priority"][$task["priority"]])) {
            $stats["priority"][$task["priority"]] = 0;
        }
        $stats["priority"][$task["priority"]]++;
    }
    if (isset($task["status"])) {
        if (!isset($stats["status"][$task["status"]])) {
            $stats["status"][$task["status"]] = 0;
        }
        $stats["status"][$task["status"]]++;
    }
}

function getOldValue(string $key): string {
    return htmlspecialchars($_POST[$key] ?? "");
}
function getSelectedFromOldValue(string $key, string $value): string {
    return (($_POST[$key] ?? "") === $value) ? "selected" : "";
}
function getCheckedFromOldValue(string $key, string $value): string {
    return in_array($value, (array)($_POST[$key] ?? []), true) ? "checked" : "";
}

?>

<!DOCTYPE html>
<!--przechowywanie danych w sesji-->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Menedżer zadań</title>

    <style>
        * {
            margin: 0;
        }

        body {
            background-color: whitesmoke;
            font-size: x-large;
            font-family: Arial, serif;
        }

        header, main, footer {
            margin: 0 auto;
            max-width: 60vw;
            width: 100%;
        }
        label {
            font-size: large;
        }


        table button {
            padding: 0 10px;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-column-gap: 15px;

        }

        .form-date label::after,
        .form-priority label::after,
        .form-title label::after,
        .form-category label::after {
            content: " *";
            color: #ff4545;
        }

        .main-form-container,
        .task-count-container,
        .overdue-count-container,
        .tasks-by-priority-container,
        .tasks-by-status-container,
        .task-list-container {
            box-shadow: 0 0 5px gainsboro;
        }

        .main-form-container {
            padding: 30px 25px;
            margin-top: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
        }

        .task-table-container {
            max-height: 400px;
            overflow: auto;
        }

        footer {
            text-align: center;
            font-size: small;
            color: dimgray;
            margin-top: 30px;
            margin-bottom: 100px;
        }

        .task-list-container {
            max-height: 500px;
            margin-top: 30px;
            border-radius: 20px;
            padding: 30px 25px;
        }

        .separator {
            padding-bottom: 10px;
            margin-bottom: 10px;
            width: 100%;
            border-bottom: 1px solid lightgray;
        }

        .tasks-by-priority-container,
        .tasks-by-status-container,
        .task-count-container,
        .overdue-count-container,
        .task-list-container,
        .main-form-container {
            background-color: white;
        }

        .tasks-by-priority-container,
        .tasks-by-status-container,
        .task-count-container,
        .overdue-count-container {
            text-align: center;
            border-radius: 20px;
            padding: 25px;
        }

        .tasks-by-priority-container,
        .tasks-by-status-container,
        .task-count-container p,
        .overdue-count-container p {
            font-size: medium;
            color: gray;
        }

        .task-count-container,
        .overdue-count-container {
            align-content: center;
        }

        .task-count {
            font-weight: bolder;
            font-size: 40px;
            color: cornflowerblue;
        }

        .task-count-gray {
            font-weight: bolder;
            font-size: 40px;
            color: darkgray;
        }

        .task-count-red {
            font-weight: bolder;
            font-size: 40px;
            color: #ff4545;
        }

        .checkboxes {
            font-size: medium;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .checkbox {
            display: flex;
            align-items: center;
            gap: 5px;
        }


        main input, main textarea {
            color: dimgray;
            font-size: large;
            font-family: Consolas, serif;
            box-sizing: border-box;
            max-width: 100%;
            max-height: 100%;
            width: 100%;
        }

        main input {
            padding-left: 7px;
            outline: none !important;
            border: 1px solid darkgray;
            border-radius: 5px;
            min-height: 40px;
        }

        main textarea {
            outline: none !important;
            border: 1px solid darkgray;
            border-radius: 5px;
            resize: none;
        }

        .dot {
            width: 18px;
            height: 18px;
            border-radius: 9px;
        }
        .red-dot {
            background-color: #ff4545;
        }
        .yellow-dot {
            background-color: #ffe300;
        }
        .green-dot {
            background-color: #07c600;
        }
        .blue-dot {
            background-color: #4782ff;
        }

        .table-entry-red {
            color: #b30000;
            background-color: #ffd3d3;
            border-radius: 8px;
        }

        .table-entry-green {
            color: #036000;
            background-color: #b9f9b7;
            border-radius: 8px;
        }

        .stats-color-and-name {
            display: flex;
        }

        .stats-color-and-name .dot {
            margin-right: 5px;
        }

        .stats-count-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        input:focus, textarea:focus {
            border: 1px solid dodgerblue;
            border-radius: 5px;
            box-shadow: 0 0 10px lightgray;
        }

        .forms-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-column-gap: 15px;
            grid-row-gap: 15px;
        }

        .additional-forms {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            grid-column-gap: 15px;
            grid-row-gap: 15px;
            margin-bottom: 15px;
        }
        .form-head {
            margin-bottom: 30px;
        }

        .ul-error {
            list-style-type: "⚠ ";
        }

        .status-message {
            padding: 15px 20px;
            font-size: medium;
            border-left: solid 5px;
            border-radius: 5px;
            margin-bottom: 30px;

        }
        .red-status-message {
            color: #b30000;
            background-color: #ffd3d3;
            border-color: #ff4545;
        }
        .blue-status-message {
            color: #002b86;
            background-color: #c8daff;
            border-color: #4782ff;
        }
        .yellow-status-message {
            color: #685d00;
            background-color: #fff6af;
            border-color: #ffe300;
        }
        .green-status-message {
            color: #036000;
            background-color: #b9f9b7;
            border-color: #07c600;
        }

        .form-title {
            grid-column: 1;
        }

        .form-category {
            grid-column: 2;
        }

        .file-form {
            margin-bottom: 30px;
        }
        .attachment-form {
            padding: 10px;
        }

        select {
            background-image: linear-gradient(to bottom, white, lightgray);
            border-radius: 3px;
            width: 100%;
            padding-left: 3px;
            height: 40px;
            font-size: large;
        }
        .form-category option {
            border-radius: 3px;
        }

        .form-description {
            grid-column: 1 / -1;
            height: 200px;
        }

        header {
            text-align: center;
            font-family: "Corbel", serif;
            padding: 20px 25px;
            border-bottom: solid dodgerblue 2px;
        }
        .form-description textarea {
            display: block;
            max-width: 100%;
            width: 100%;
            height: 70%;
        }

        select {
            background-image: linear-gradient(to bottom, white, lightgray);
        }

        select option {
            background-color: dimgray;
            color: white;
        }

        button {
            height: 40px;
            font-size: large;
            padding: 0 25px;
            background-color: white;
            border-radius: 3px;
            border: solid 1px dimgray;
        }
        button:hover {
            background-color: #f3f3f3;
        }

        .red-border-button {
            border-color: #ff4545;
            color: #ff4545;
        }
        .red-border-button:hover {
            color: #b30000;
            background-color: #ffd3d3;
        }

        .red-button {
            border-color: #ff4545;
            background-color: #ff4545;
            color: white;
        }

        .red-button:hover {
            background-color: #dc2424;
            border-color: #dc2424;
        }

        .task-list-head {
            margin-bottom: 10px;
        }

        .button-row {
            margin-top: 15px;
            display: flex;
            justify-content: right;
        }
        .button-row button {
            margin-left: 15px;
        }
        .button-important {
            color: white;
            background-color: #1a8dff;
        }
        .button-important:hover {
            background-color: #117de8;
        }

        table {
            font-size: medium;
        }

        .task-table {
            border-collapse: collapse;
            text-align: left;
            width: 100%;
        }

        .task-table thead {
            background-color: #4ca7ff;
            color: white;
        }

        .task-table thead th, .task-table tbody td {
            max-width: 100px;
            font-weight: normal;
            text-align: center;
            padding: 8px 2px;
        }

        .task-table tr {
            border-bottom: solid 4px white;
        }

        .task-list-control-panel {
            display: flex;
            flex-direction: row-reverse;
            margin-bottom: 10px;
        }

        .no-tasks-message-box {
            text-align: center;
            color: darkgray;
        }

        @media screen and
        (max-width: 600px) {
            .main-form-container {
                margin-top: 25px;
            }
            .button-row {
                align-items: center;
                margin-top: 30px;
                display: flex;
                justify-content: space-between;
            }
            .button-row button {
                font-size: x-large;
                width: 30%;
            }
            .form-description {
                margin: 0;
            }
            .form-description textarea {
                height: 75%;
            }
            .forms-box,
            .additional-forms {
                grid-template-columns: 1fr;
                grid-column-gap: 15px;
                grid-row-gap: 8px;
            }
            .form-category {
                grid-column: 1;
            }
            .form-description {
                grid-column: 1;
            }

            label,
            select,
            main input,
            main textarea,
            .status-message {
                font-size: 1.32rem;
            }

            body {
                background-color: whitesmoke;
                font-family: Arial, serif;
            }
            select {
                height: 50px;
            }
            main, footer {
                max-width: 95vw;
                width: 100%;
            }
            header {
                max-width: 95vw;
                font-size: x-large;
                text-align: center;
                padding: 15px 0;
                border-bottom: solid dodgerblue 2px;
            }
            .checkboxes {
                font-size: x-large;
                display: flex;
                flex-direction: column;
            }
            .checkboxes div {
                display: grid;
                grid-template-columns: 1fr 6fr;
                justify-content: left;
            }
            .checkboxes div label {
                text-align: right;
            }
            main input {
                min-height: 50px;
            }
            button {
                width: 100%;
            }

            .button-row button {
                margin-left: 0;
                width: 49%;
                font-size: large;
                height: 60px;
            }

            .stats-container {
                grid-template-columns: 1fr;
                grid-row-gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <h2>Rozbudowany Menedżer Zadań</h2>
    </header>
    <main>
        <div class="main-form-container">
            <div class="form-head">
                <h3>Dodaj nowe zadanie</h3>
            </div>

            <!--send request response messages (success, error)-->
            <?php if ($messageLocation === "top" || $messageLocation === ""): ?>
                <?php if (!empty($errors)): ?>
                    <div class="status-message <?= htmlspecialchars($messageColor) ?>-status-message">
                        Error:
                        <ul class="ul-error">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($message !== ""): ?>
                    <div class="status-message <?= htmlspecialchars($messageColor) ?>-status-message">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!--Formularz-->
            <form method="POST" action="index.php" enctype="multipart/form-data">

                <div class="forms-box">
                    <div class="form-title">
                        <label for="title">Tytuł zadania:</label>
                        <input type="text" id="title" name="title" value="<?= getOldValue("title") ?>" placeholder="Lorem ipsum...">
                    </div>

                    <div class="form-category">
                        <label for="category">Kategoria:</label>
                        <select id="category" name="category">
                            <option value="">Wybierz kategorię</option>
                            <option value="Domowe" <?= htmlspecialchars(getSelectedFromOldValue("category", "Domowe")) ?>>Domowe</option>
                            <option value="Praca" <?= htmlspecialchars(getSelectedFromOldValue("category", "Praca")) ?>>Praca</option>
                            <option value="Nauka" <?= htmlspecialchars(getSelectedFromOldValue("category", "Nauka")) ?>>Nauka</option>
                            <option value="Hobby" <?= htmlspecialchars(getSelectedFromOldValue("category", "Hobby")) ?>>Hobby</option>
                            <option value="Inne" <?= htmlspecialchars(getSelectedFromOldValue("category", "Inne")) ?>>Inne</option>
                        </select>
                    </div>

                    <div class="form-description">
                        <label for="description">Opis zadania:</label>
                        <textarea type="text" id="description" name="description" placeholder="Lorem ipsum dolor sit amet..."><?= getOldValue("description") ?></textarea>
                    </div>

                </div>

                <div class="additional-forms">
                    <div class="form-priority">
                        <label for="priority">Priorytet:</label>
                        <select id="priority" name="priority">
                            <option value="">Wybierz priorytet</option>
                            <option value="Wysoki" <?= htmlspecialchars(getSelectedFromOldValue("priority", "Wysoki")) ?>>Wysoki</option>
                            <option value="Średni" <?= htmlspecialchars(getSelectedFromOldValue("priority", "Średni")) ?>>Średni</option>
                            <option value="Niski" <?= htmlspecialchars(getSelectedFromOldValue("priority", "Niski")) ?>>Niski</option>
                        </select>
                    </div>

                    <div class="form-status">
                        <label for="status">Status:</label>
                        <select id="status" name="status">
                            <option value="">Wybierz status</option>
                            <option value="Nowe" <?= htmlspecialchars(getSelectedFromOldValue("status", "Nowe")) ?>>Nowe</option>
                            <option value="W trakcie" <?= htmlspecialchars(getSelectedFromOldValue("status", "W trakcie")) ?>>W trakcie</option>
                            <option value="Ukończone" <?= htmlspecialchars(getSelectedFromOldValue("status", "Ukończone")) ?>>Ukończone</option>
                        </select>
                    </div>

                    <div class="form-date">
                        <label for="date">Data wykonania:</label>
                        <input type="date" id="date" name="date" value="<?= getOldValue("date") ?>">
                    </div>

                    <div class="form-time">
                        <label for="time">Szacowany czas (minuty):</label>
                        <input type="number" id="time" name="time" value="<?= getOldValue("time") ?>" placeholder="np. 60, 180...">
                    </div>

                    <div class="form-location">
                        <label for="location">Lokalizacja:</label>
                        <input type="text" id="location" name="location" value="<?= getOldValue("location") ?>" placeholder="np. Dom">
                    </div>
                    <div class="form-person">
                        <label for="person">Osoba przypisana:</label>
                        <input type="text" id="person" name="person" value="<?= getOldValue("person") ?>">
                    </div>

                </div>

                <div class="file-form">
                    <label for="attachment">Załącznik:</label>
                    <input type="file" name="attachment" id="attachment" class="attachment-form">
                </div>

                <label>Potrzebne zasoby:</label>
                <div class="checkboxes">
                    <?php foreach (["Komputer", "Internet", "Telefon", "Samochód", "Książka", "Narzędzia", "Dokumenty", "Inne"] as $resource): ?>
                        <div class="checkbox">
                            <input type="checkbox" id="check" name="resources[]" value="<?= htmlspecialchars($resource) ?>"
                            <?= htmlspecialchars(getCheckedFromOldValue("resources", $resource)) ?>>
                            <label for="check"><?= htmlspecialchars($resource) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="button-row">
                    <button type="reset" id="clear" name="clear-button">Wyczyść</button>
                    <button type="submit" name="submit-button" id="submit" class="button-important">Wyślij zadanie</button>
                </div>
            </form>
        </div>





        <div class="stats-container">


            <div class="task-count-container">
                <div class="task-count">
                    <?= htmlspecialchars(count($_SESSION["tasks"])) ?>
                </div>
                <p>łącznie zadań</p>
            </div>

            <div class="overdue-count-container">
                <?php foreach ($_SESSION["tasks"] as $i => $task): ?>
                    <?php if (strtotime($task["date"]) < strtotime('today') && $task["status"] !== "Ukończone"): ?>
                        <?php $overdueAmount++; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class=<?= (int)htmlspecialchars($overdueAmount) === 0 ? "task-count-gray" : "task-count-red" ?>>
                    <?= htmlspecialchars($overdueAmount) ?>
                </div>
                <p>zadań zaległych</p>
            </div>


            <div class="tasks-by-priority-container">
                <p>Według priorytetu</p>
                <div class="separator"></div>

                <!--lista-->
                <div class="stats-count-row">
                    <div class="stats-color-and-name">
                        <div class="dot red-dot"></div><p>Wysoki</p>
                    </div>
                    <div class="stats-count"><?= htmlspecialchars($stats["priority"]["Wysoki"] ?? "0") ?></div>
                </div>

                <div class="stats-count-row">
                    <div class="stats-color-and-name">
                        <div class="dot yellow-dot"></div><p>Średni</p>
                    </div>
                    <div class="stats-count"><?= htmlspecialchars($stats["priority"]["Średni"] ?? "0") ?></div>
                </div>

                <div class="stats-count-row">
                    <div class="stats-color-and-name">
                        <div class="dot green-dot"></div><p>Niski</p>
                    </div>
                    <div class="stats-count"><?= htmlspecialchars($stats["priority"]["Niski"] ?? "0") ?></div>
                </div>
            </div>


            <div class="tasks-by-status-container">
                <p>Według statusu</p>
                <div class="separator"></div>

                <!--lista-->
                <div class="stats-count-row">
                    <div class="stats-color-and-name">
                        <div class="dot blue-dot"></div>Nowe
                    </div>
                    <div class="stats-count"><?= htmlspecialchars($stats["status"]["Nowe"] ?? "0") ?></div>
                </div>

                <div class="stats-count-row">
                    <div class="stats-color-and-name">
                        <div class="dot yellow-dot"></div>W trakcie
                    </div>
                    <div class="stats-count"><?= htmlspecialchars($stats["status"]["W trakcie"] ?? "0") ?></div>
                </div>

                <div class="stats-count-row">
                    <div class="stats-color-and-name">
                        <div class="dot green-dot"></div>Ukończone
                    </div>
                    <div class="stats-count"><?= htmlspecialchars($stats["status"]["Ukończone"] ?? "0") ?></div>
                </div>
            </div>
        </div>


        <!--lista istniejących zadań i działania na tych zadaniach-->

        <div class="task-list-container">
            <div class="task-list-head">
                Lista zadań (<?= htmlspecialchars(count($_SESSION["tasks"])); ?>):
            </div>

            <?php if ($messageLocation === "task_list" && $message !== ""): ?>
                <div class="status-message <?= htmlspecialchars($messageColor) ?>-status-message">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($_SESSION["tasks"])): ?>
                <div class="no-tasks-message-box">Brak zadań. Dodaj zadania powyżej.</div>
            <?php else: ?>
                <div class="task-list-control-panel">
                    <form method="POST" action="index.php" onsubmit="return confirm('Czy na pewno chcesz usunąć wszystkie zadania?')">
                        <button id="clear-all-tasks" name="clear_all_tasks" class="red-border-button">Usuń wszystkie</button>
                    </form>
                </div>
                <div class="task-table-container">
                    <table class="task-table">
                        <thead>
                        <tr>
                            <th>Nr.</th>
                            <th>Tytuł</th>
                            <th>Kategoria</th>
                            <th>Priorytet</th>
                            <th>Status</th>
                            <th>Czas utworzenia</th>
                            <th>Data</th>
                            <th>Czas</th>
                            <th>Lokalizacja</th>
                            <th>Osoba</th>
                            <th>Załącznik</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($_SESSION["tasks"] as $i => $task): ?>
                            <tr>
                                <td><?= htmlspecialchars($i + 1) ?></td>
                                <td><?= htmlspecialchars($task["title"] === "" ? "!!" : $task["title"]) ?></td>
                                <td><?= htmlspecialchars($task["category"] === "" ? "!!" : $task["category"]) ?></td>
                                <td><?= htmlspecialchars($task["priority"] === "" ? "!!" : $task["priority"]) ?></td>
                                <td <?= htmlspecialchars($task["status"]) === "Ukończone" ? "class=table-entry-green" : "" ?>><?= htmlspecialchars($task["status"] === "" ? "--" : $task["status"]) ?></td>
                                <td><?= htmlspecialchars($task["created_at"] === "" ? "--" : date('d.m.Y H:i', $task["created_at"])) ?></td>
                                <td <?= htmlspecialchars((strtotime($task["date"]) < strtotime('today') && $task["status"] !== "Ukończone") ? "class=table-entry-red" : "") ?>>
                                    <?= htmlspecialchars($task["date"] === "" ? "!!" : ((strtotime($task["date"]) < strtotime('today') && $task["status"] !== "Ukończone") ? "Po terminie! (".$task["date"].")" : $task["date"])) ?>
                                </td>
                                <td><?= htmlspecialchars($task["time"] === "" ? "--" : $task["time"]) ?></td>
                                <td><?= htmlspecialchars($task["location"] === "" ? "--" : $task["location"]) ?></td>
                                <td><?= htmlspecialchars($task["person"] === "" ? "--" : $task["person"]) ?></td>
                                <td>
                                    <form method="POST" action="index.php">
                                        <input type="hidden" name="downloaded_file_name" value="<?= htmlspecialchars($task["file_path"]) ?>">
                                        <?= htmlspecialchars($task["file_path"]) === "" ? "--" : "<a href=index.php?file={$task["file_path"]}><button type=submit name=download_file>Pobierz</button></a>" ?>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="index.php" onsubmit="return confirm('Czy chcesz usunąć to zadanie?')">
                                        <input type="hidden" name="deleted_task_index" value="<?= htmlspecialchars($i) ?>">
                                        <input type="hidden" name="deleted_task_attachment" value="<?= htmlspecialchars($task["file_path"]) ?>">
                                        <button type="submit" name="delete_task" class="red-button">Usuń</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <footer>
        <?= htmlspecialchars(date("Y")) ?> Menedżer Zadań
    </footer>
</body>
</html>