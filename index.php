<?php
//unset($_SESSION);
session_start();
//$_SESSION = [];


//falls kein Task vorhanden (Session), leeres Array
if (!isset($_SESSION["task"]) || empty($_SESSION["task"])) {
    $_SESSION["task"] = unserialize(file_get_contents("./todo.csv"));    
}

//hinzufügen eines neuen Tasks in das "task" Session Array mit button add_task
if (isset($_POST["add_task"])) {
    $newTask = trim($_POST["task"]);

    if (empty($_SESSION["task"])) {
        $sortierIndex = 0;
    } else {
        $sortierIndex = max(array_column($_SESSION["task"], "sortierIndex"))+1;
    }
    
    if($_POST["urgent-check"] === "on"){
        $urgent = true;
    } else {
        $urgent = false;
    }

    if ($newTask !== "") {
        if (!str_contains($newTask, ',')) {
            $_SESSION["task"][] = [
            "text" => $newTask,
            "done" => false,
            "urgent" => $urgent,
            "sortierIndex" => $sortierIndex
        ];
        } elseif (str_contains($newTask, ',')) {
            $newTaskArray = explode(",", $newTask);

            foreach ($newTaskArray as $task) {
                if (trim($task) === "") {
                    continue;
                }
                $_SESSION["task"][] = [
                "text" => $task,
                "done" => false,
                "urgent" => $urgent,
                "sortierIndex" => $sortierIndex++
                ];
            }
        } 
    }
}

//task im editmode auf urgent setzen
if (isset($_POST["urgent-index"])) {
    $urgentIndex = ($_POST["urgent-index"]);

    if (isset($_SESSION["task"][$urgentIndex])) {
        $_SESSION["task"][$urgentIndex]["urgent"] = !$_SESSION["task"][$urgentIndex]["urgent"];
    }
}


//task auf erledigt setzen mit toggle
if (isset($_POST["toggle"])) {
    $doneIndex = ($_POST["toggle"]);

    if (isset($_SESSION["task"][$doneIndex])) {
        $_SESSION["task"][$doneIndex]["done"] = !$_SESSION["task"][$doneIndex]["done"];
    }
}

//task löschen mit delete-task
if (isset($_POST["delete-task"])) {
    $index = ($_POST["delete-index"]);

    if (isset($_SESSION["task"][$index])) {
        unset($_SESSION["task"][$index]);
    }
}

$remainingCount = 0;

foreach ($_SESSION["task"] as $task)  {
    if (!$task["done"]){
        $remainingCount++;
    }
}

// Aufgabe im Edit-Modus nach oben verschieben
if (isset($_POST["sort-up"])) {
    $index = $_POST["sort-index"];

    if (isset($_SESSION["task"][$index - 1])) {
        $temp = $_SESSION["task"][$index]["sortierIndex"];
        $_SESSION["task"][$index]["sortierIndex"] = $_SESSION["task"][$index - 1]["sortierIndex"];
        $_SESSION["task"][$index - 1]["sortierIndex"] = $temp;
    }
}

// Aufgabe im Edit-Modus nach unten verschieben
if (isset($_POST["sort-down"])) {
    $index = $_POST["sort-index"];

    if (isset($_SESSION["task"][$index + 1])) {
        $temp = $_SESSION["task"][$index]["sortierIndex"];
        $_SESSION["task"][$index]["sortierIndex"] = $_SESSION["task"][$index + 1]["sortierIndex"];
        $_SESSION["task"][$index + 1]["sortierIndex"] = $temp;
    }
}

//task-liste bearbeitbar machen (edit mode)
if (isset($_POST["edit"]) && $_POST["edit"] === "true") {
    $editIndex = ($_POST["edit-index"]);

    $_SESSION["task"][$editIndex]["text"] = $_POST["text"];

}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    //Sortierlogik im POST
    function vergleicheSortierIndex(array $a, array $b) {
        return $a["sortierIndex"] <=> $b["sortierIndex"];
    }

    usort($_SESSION["task"], "vergleicheSortierIndex");

    $todoFile = file_put_contents("./todo.csv", serialize($_SESSION["task"]));
    
    // soll im editmode bleiben, wenn input bearbeitet wird, gelöscht oder urgent gesetzt wird 
    if(isset($_POST["edit-index"]) || isset($_POST["delete-index"]) || isset($_POST["urgent-index"]) || isset($_POST["add_task"]) || isset($_POST["sort-index"])) {
        header("location: " . $_SERVER['PHP_SELF'] . "?action=edit");
    } else {
        header("location: " . $_SERVER['PHP_SELF'] . "?action=normal");
    }  
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="main.css">
    <title>my todo list</title>
</head>
<body>
    <div class="todo-card">
        <h1>my to do</h1>
        
        <form method="post" class="todo-form">
            <div class="todo-form-div">
                <input type="text" class="todo-form-input" name="task" placeholder="Add new task" autocomplete="off" required>
                <button type="submit" name="add_task" class="btn_add">+</button>
            </div>
            <div class="urgent-div">
                <input type="checkbox" name="urgent-check" class="urgent-checkbox">
                <span class="urgent-text"> urgent task</span>
            </div>
        </form>
       
        <hr class="line">

         <?php if (isset($_GET["action"]) && $_GET["action"] === "edit"): ?>
            <form method="get" class="edit-form">
                <input type="hidden" name="action" value="normal">
                <button type="submit" action="" class="btn_edit">edit</button>
            </form>
         <?php else: ?>
            <form method="get" class="edit-form">
                <input type="hidden" name="action" value="edit">
                <button type="submit" action="" class="btn_edit">edit</button>
            </form>
        <?php endif; ?> 

        <ul class="todo-list">
        <?php foreach ($_SESSION["task"] as $key => $task): ?> 
            <?php if (isset($_GET["action"]) && $_GET["action"] === "edit"): ?>
                    <li class="todo-item_urgent <?= $task['urgent'] ? 'is-urgent' : '' ?>">
                    <form method="post" class="sort-form">
                        <input type="hidden" name="sort-index" value="<?= $key ?>">
                        <button type="submit" name="sort-up" class="btn_sort-up">⇑</button>
                        <button type="submit" name="sort-down" class="btn_sort-down">⇓</button>
                    </form>
                    <div class="edit-row"> 
                        <form method="post" class="toggle-form">
                            <input type="hidden" name="edit-index" value="<?= $key ?>">
                            <input type="hidden" name="edit" value="true">
                                <input type="text" class="todo-form-input_urgent <?= $task['urgent'] ? 'is-urgent' : '' ?>" name="text" placeholder="<?= $task["text"] ?>" onchange="this.form.submit()">  
                        </form>
                        <form method="post" class="delete-form">
                            <input type="hidden" name="delete-index" value="<?= $key ?>">
                            <button type="submit" name="delete-task" class="btn_delete">X</button>
                        </form>
                    </div>
                        <form method="post" class="urgent-form">
                            <input type="hidden" name="urgent-index" value="<?= $key ?>">
                            <div class="urgent-div">
                                <input type="checkbox" name="urgent-check" class="urgent-checkbox <?= $task['urgent'] ? 'is-urgent' : '' ?>"<?= $task['urgent'] ? 'checked' : '' ?> onchange="this.form.submit()">
                                <span class="urgent-text <?= $task['urgent'] ? 'is-urgent-text' : '' ?>"> urgent task</span> 
                            </div>
                        </form>
                    </li>
                <?php else: ?>
                        <li class="todo-item <?= $task['urgent'] ? 'is-urgent' : '' ?>">
                        
                            <form method="post" class="toggle-form">
                                <input type="hidden" name="toggle" value="<?= $key ?>">
                                    <input type="checkbox" class="checkbox" <?= $task['done'] ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <span class="task-text 
                                        <?= $task['done'] ? ($task["urgent"] ? 'done-urgent' : 'done') : '' ?>">
                                        <?= $task["text"] ?>
                                    </span>
                            </form>
                        </li>
            <?php endif; ?>  
        <?php endforeach; ?>   
        </ul>

        <p class="counter">My remaining todos: <?= $remainingCount ?></p>

    </div>
</body>
</html>
