<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "Task Management API",
    description: "Mobiva Test Case - Task Management System API Documentation",
    contact: new OA\Contact(
        name: "API Support",
        email: "support@example.com"
    )
)]
#[OA\Server(
    url: "http://localhost:8001",
    description: "Local Development Server"
)]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "JWT"
)]
#[OA\Schema(
    schema: "Team",
    type: "object",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "name", type: "string", example: "Development Team"),
        new OA\Property(property: "description", type: "string", example: "Team description"),
        new OA\Property(property: "owner_id", type: "integer", example: 1),
        new OA\Property(property: "created_at", type: "string", format: "date-time"),
        new OA\Property(property: "updated_at", type: "string", format: "date-time"),
        new OA\Property(property: "owner", ref: "#/components/schemas/User"),
        new OA\Property(property: "members", type: "array", items: new OA\Items(ref: "#/components/schemas/User"))
    ]
)]
#[OA\Schema(
    schema: "Task",
    type: "object",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "title", type: "string", example: "Task title"),
        new OA\Property(property: "description", type: "string", example: "Task description"),
        new OA\Property(property: "status", type: "string", enum: ["pending", "in_progress", "completed"], example: "pending"),
        new OA\Property(property: "priority", type: "string", enum: ["low", "medium", "high"], example: "medium"),
        new OA\Property(property: "assigned_user_id", type: "integer", nullable: true, example: 2),
        new OA\Property(property: "team_id", type: "integer", example: 1),
        new OA\Property(property: "created_by", type: "integer", example: 1),
        new OA\Property(property: "due_date", type: "string", format: "date", nullable: true, example: "2024-12-31"),
        new OA\Property(property: "created_at", type: "string", format: "date-time"),
        new OA\Property(property: "updated_at", type: "string", format: "date-time"),
        new OA\Property(property: "team", ref: "#/components/schemas/Team"),
        new OA\Property(property: "assignedUser", ref: "#/components/schemas/User", nullable: true),
        new OA\Property(property: "creator", ref: "#/components/schemas/User")
    ]
)]
#[OA\Schema(
    schema: "TaskFile",
    type: "object",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "task_id", type: "integer", example: 1),
        new OA\Property(property: "filename", type: "string", example: "document.pdf"),
        new OA\Property(property: "original_name", type: "string", example: "original_document.pdf"),
        new OA\Property(property: "file_path", type: "string", example: "task-files/document.pdf"),
        new OA\Property(property: "created_at", type: "string", format: "date-time"),
        new OA\Property(property: "updated_at", type: "string", format: "date-time")
    ]
)]
#[OA\Schema(
    schema: "ApiResponse",
    type: "object",
    properties: [
        new OA\Property(property: "success", type: "boolean", example: true),
        new OA\Property(property: "message", type: "string", example: "Operation successful"),
        new OA\Property(property: "data", type: "object", nullable: true)
    ]
)]
#[OA\Schema(
    schema: "AuthResponse",
    type: "object",
    properties: [
        new OA\Property(property: "success", type: "boolean", example: true),
        new OA\Property(property: "message", type: "string", example: "Login successful"),
        new OA\Property(property: "data", type: "object", properties: [
            new OA\Property(property: "user", ref: "#/components/schemas/User"),
            new OA\Property(property: "token", type: "string", example: "1|abcdef...")
        ])
    ]
)]
#[OA\Schema(
    schema: "ValidationError",
    type: "object",
    properties: [
        new OA\Property(property: "success", type: "boolean", example: false),
        new OA\Property(property: "message", type: "string", example: "Validation failed"),
        new OA\Property(property: "errors", type: "object", example: ["field" => ["Field is required"]])
    ]
)]
abstract class Controller
{
    //
}
