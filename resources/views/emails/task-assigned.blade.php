<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Task Assigned</title>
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
            background-color: #007bff;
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
            border-left: 4px solid #007bff;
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
            <h1>New Task Assigned</h1>
        </div>
        
        <div class="content">
            <p>Hello {{ $user->name }},</p>
            
            <p>You have been assigned a new task in the <strong>{{ $team->name }}</strong> team.</p>
            
            <div class="task-details">
                <h3>{{ $task->title }}</h3>
                <p><strong>Description:</strong> {{ $task->description }}</p>
                <p><strong>Status:</strong> {{ ucfirst($task->status) }}</p>
                @if($task->due_date)
                    <p><strong>Due Date:</strong> {{ $task->due_date->format('Y-m-d H:i') }}</p>
                @endif
                <p><strong>Team:</strong> {{ $team->name }}</p>
            </div>
            
            <p>Please log in to your dashboard to view more details and start working on this task.</p>
        </div>
        
        <div class="footer">
            <p>This is an automated message from the Task Management System.</p>
        </div>
    </div>
</body>
</html>
