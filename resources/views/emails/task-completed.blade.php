<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Task Completed</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #28a745;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .content {
            padding: 20px;
            background-color: #f9f9f9;
        }
        .task-details {
            background-color: white;
            padding: 15px;
            border-left: 4px solid #28a745;
            margin: 15px 0;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Task Completed! 🎉</h1>
        </div>
        
        <div class="content">
            <p>Great news!</p>
            
            <p>The following task has been completed in the <strong>{{ $team->name }}</strong> team:</p>
            
            <div class="task-details">
                <h3>{{ $task->title }}</h3>
                <p><strong>Description:</strong> {{ $task->description }}</p>
                <p><strong>Completed by:</strong> {{ $task->assignedUser->name }}</p>
                <p><strong>Team:</strong> {{ $team->name }}</p>
                @if($task->due_date)
                    <p><strong>Due Date:</strong> {{ $task->due_date->format('Y-m-d H:i') }}</p>
                @endif
            </div>
            
            <p>Congratulations to the team on completing this task!</p>
        </div>
        
        <div class="footer">
            <p>This is an automated message from the Task Management System.</p>
        </div>
    </div>
</body>
</html>
