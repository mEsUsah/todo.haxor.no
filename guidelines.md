# Todo Haxor - Codebase Guidelines

**Last Updated:** December 17, 2026  
**Laravel Version:** 13.48.0  
**PHP Version:** 8.4.1

---

## Table of Contents
1. [Project Overview](#project-overview)
2. [Architecture & Structure](#architecture--structure)
3. [Backend Patterns](#backend-patterns)
4. [Frontend Patterns](#frontend-patterns)
5. [Database Design](#database-design)
6. [Real-Time Broadcasting](#real-time-broadcasting)
7. [Authentication & Authorization](#authentication--authorization)
8. [Routing Conventions](#routing-conventions)
9. [Code Style & Standards](#code-style--standards)
10. [Development Workflow](#development-workflow)
11. [Testing Strategy](#testing-strategy)
12. [Deployment](#deployment)
13. [Common Patterns](#common-patterns)
14. [Improvement Recommendations](#improvement-recommendations)

---

## Project Overview

**Todo Haxor** is a real-time collaborative todo list application that enables multiple users to work together on shared task lists with instant synchronization via WebSockets.

### Core Technologies
- **Backend:** Laravel 13.48.0 (PHP 8.4.1)
- **Frontend:** Vue.js 3.5.13 with Options API
- **Real-Time:** Pusher/Laravel Echo 1.18.0
- **Authentication:** Laravel Sanctum 4.5.0 + Laravel UI (Bootstrap-based auth scaffolding)
- **Styling:** Bootstrap 5 + Custom Sass
- **Build Tools:** Laravel Mix (legacy) + Vite
- **Testing:** PHPUnit 12.5.50
- **Code Quality:** Laravel Pint 1.33.0
- **Development:** DDev + Laravel Sail 1.72.0

### Application Features
- Real-time task creation, completion, and deletion
- Task renaming with instant sync
- Pending/Completed task views
- Long-press gesture for task editing (mobile-friendly)
- Multi-user collaboration on shared lists
- Admin-managed user system
- Custom privilege-based access control

---

## Architecture & Structure

### Laravel Version Context
This application **upgraded from Laravel 10 to Laravel 11, and later to Laravel 13** without migrating to the new streamlined file structure. The legacy structure remains fully supported in Laravel 13.

**Key Implications:**
- Middleware lives in `app/Http/Middleware/`
- Middleware registration in `app/Http/Kernel.php` (not `bootstrap/app.php`)
- Service providers in `app/Providers/`
- Exception handling in `app/Exceptions/Handler.php`
- Console kernel in `app/Console/Kernel.php`

### Directory Structure

```
app/
├── Console/
│   ├── Kernel.php                    # Console kernel, schedule registration
│   └── Commands/
│       ├── CreateAdmin.php           # haxor:create-admin
│       └── ListUsers.php             # haxor:list-users
├── Events/
│   ├── TaskCreated.php              # Broadcast when task added
│   ├── TaskDeleted.php              # Broadcast when task removed
│   ├── TaskRenamed.php              # Broadcast when task title changes
│   └── TaskUpdated.php              # Broadcast when task completion toggled
├── Exceptions/
│   └── Handler.php                   # Exception handling
├── Http/
│   ├── Kernel.php                    # HTTP kernel, middleware registration
│   ├── Controllers/
│   │   ├── HomeController.php       # Dashboard view
│   │   ├── TaskListController.php   # List views (with auth)
│   │   ├── TaskListXhrController.php # List API (JSON responses)
│   │   ├── TasksXhrController.php   # Task API (JSON responses)
│   │   ├── UsersController.php      # User management
│   │   └── Auth/                     # Laravel UI auth controllers
│   └── Middleware/
│       ├── Authenticate.php
│       ├── VerifyCsrfToken.php
│       └── ... (standard Laravel middleware)
├── Models/
│   ├── Task.php                      # Task model (simple)
│   ├── TaskList.php                  # List model (renamed from lists table)
│   └── User.php                      # User with privilege_id
├── Policies/
│   ├── TaskListPolicy.php           # List authorization (allows all authenticated)
│   └── UserPolicy.php               # User authorization (admin-only)
└── Providers/
    ├── AppServiceProvider.php
    ├── AuthServiceProvider.php      # Policy registration
    ├── BroadcastServiceProvider.php
    ├── EventServiceProvider.php
    └── RouteServiceProvider.php

resources/
├── js/
│   ├── App.vue                       # Root Vue component
│   ├── app.js                        # Entry point, component registration
│   ├── bootstrap.js                  # Axios + Laravel Echo setup
│   └── components/
│       ├── AddTask.vue              # Task input form
│       ├── BaseButton.vue           # Reusable button
│       ├── BaseCard.vue             # Reusable card wrapper
│       ├── Modal.vue                # Task editing modal
│       ├── TabsWrapper.vue          # Pending/Completed tabs
│       ├── TaskItem.vue             # Individual task display
│       ├── accordian.js             # Vanilla JS utility
│       └── menu.js                  # Vanilla JS utility
├── sass/
│   ├── app.scss                      # Main styles
│   ├── _variables.scss              # Sass variables
│   ├── base/                        # Base styles
│   └── components/                  # Component styles
└── views/
    ├── layouts/
    │   ├── app.blade.php            # Main app layout
    │   └── landing.blade.php        # Landing page layout
    ├── sections/
    │   ├── lists.blade.php          # Lists index
    │   ├── lists/
    │   │   └── show.blade.php       # Single list view (Vue mount point)
    │   └── users/
    │       └── index.blade.php      # User management
    ├── parts/
    │   ├── header.blade.php
    │   └── footer.blade.php
    └── auth/                         # Laravel UI authentication views

database/
├── migrations/
│   ├── 2014_10_12_000000_create_users_table.php
│   ├── 2022_07_31_151143_create_lists_table.php
│   ├── 2022_07_31_151647_add_name_to_lists_table.php
│   ├── 2022_08_09_154302_create_tasks_table.php
│   ├── 2022_08_09_155046_add_list_to_tasks.php
│   ├── 2022_08_20_192025_add_priveleges_to_users_table.php
│   └── 2024_10_01_214355_rename_lists_table.php
└── factories/
    └── UserFactory.php

config/
├── user.php                          # Custom config (privilege definitions)
├── broadcasting.php                  # Pusher configuration
└── ... (standard Laravel config files)

routes/
├── web.php                           # All routes (view + XHR)
├── api.php                           # Minimal (Sanctum only)
├── channels.php                      # Broadcasting authorization
└── console.php                       # Console route registration
```

---

## Backend Patterns

### 1. Controller Separation Pattern

**CRITICAL:** This application uses a clear separation between view controllers and XHR/API controllers.

#### View Controllers
Return Blade views with authorization checks:
```php
// app/Http/Controllers/TaskListController.php
public static function index()
{
    Gate::authorize('viewAny', TaskList::class);
    $lists = TaskList::all();
    return view('sections.lists', ['lists' => $lists]);
}

public static function show($id)
{
    $list = TaskList::where('id', $id)->first();
    Gate::authorize('view', $list);
    return view('sections.lists.show', [
        'id' => $id,
        'list' => $list
    ]);
}
```

#### XHR Controllers
Return JSON responses without authorization (auth middleware handles it):
```php
// app/Http/Controllers/TaskListXhrController.php
public static function index()
{
    $lists = TaskList::select('id','name')->get();
    return response()->json($lists);
}

public static function show($id)
{
    $tasks = Task::where("list", $id)
        ->select('id', 'title','complete')
        ->get();
    return response()->json($tasks);
}
```

**Naming Convention:**
- View: `{Resource}Controller.php`
- XHR/API: `{Resource}XhrController.php`

**Benefits:**
- Clear separation of concerns
- Easy to locate view vs API logic
- Consistent authorization patterns

### 2. Static Methods on Controllers

**Pattern:** Controllers use static methods for simple operations:
```php
public static function index()
{
    // ...
}
```

**When to Use:**
- Simple CRUD operations
- No dependency injection needed
- Stateless operations

**When NOT to Use:**
- Complex business logic
- Multiple dependencies
- Service layer interactions

### 3. Model Conventions

Models are intentionally simple with minimal logic:

```php
// app/Models/Task.php
class Task extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'title',
        'complete',
        'list'
    ];
}
```

**Key Points:**
- Mass assignment protection via `$fillable`
- No explicit relationships defined (uses direct queries)
- Minimal model logic (lean models pattern)
- Standard timestamps enabled

**Improvement Opportunity:** Define Eloquent relationships:
```php
// Task model
public function taskList(): BelongsTo
{
    return $this->belongsTo(TaskList::class, 'list');
}

// TaskList model
public function tasks(): HasMany
{
    return $this->hasMany(Task::class, 'list');
}
```

### 4. Validation Pattern

**Current Pattern:** Inline validation in controllers:
```php
$validated = $request->validate([
    'title' => ['required', 'string', 'max:255'],
    'list'  => ['required', 'integer', 'min:0', 'max:99999'],
    'complete' => ['nullable', 'integer', 'min:0', 'max:1']
]);

$task->fill($validated);
```

**Validation Rules Used:**
- Array syntax: `['required', 'string', 'max:255']`
- Required vs nullable fields
- Type validation (string, integer, email)
- Range constraints (min, max)
- Uniqueness checks (unique:users)
- Password confirmation (confirmed)

**Best Practice:** Move to Form Request classes:
```php
// app/Http/Requests/StoreTaskRequest.php
class StoreTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'list'  => ['required', 'integer', 'min:0', 'max:99999']
        ];
    }
}

// Then in controller:
public function create(StoreTaskRequest $request)
{
    $task = Task::create($request->validated());
    // ...
}
```

### 5. Broadcasting Integration

Broadcasting is integrated **at the controller level** immediately after database operations:

```php
public function create(Request $request)
{
    $validated = $request->validate([...]);
    
    $task = new Task;
    $task->fill($validated);
    $task->complete = 0;
    $task->save();

    // Broadcast immediately after save
    broadcast(new TaskCreated($task->list, $task->id, $task->title));

    return response()->json(['task' => $task]);
}

public function update(Request $request, $id)
{
    $validated = $request->validate([...]);
    $task = Task::find($id);
    $task->fill($validated);
    $task->save();

    // Conditional broadcasting based on what changed
    if(isset($validated['complete'])){
        broadcast(new TaskUpdated($task->list, $task->id, $task->complete));
    }
    if(isset($validated['title'])){
        broadcast(new TaskRenamed($task->list, $task->id, $task->title));
    }

    return response()->json(['task' => $task]);
}
```

**Key Pattern:** Different events for different types of updates enables granular frontend handling.

---

## Frontend Patterns

### 1. Vue.js 3 Architecture

**Framework Choice:** Vue 3 with **Options API** (not Composition API)

**Mount Pattern:**
```javascript
// resources/js/app.js
const todoList = document.getElementById('todo');
if(todoList){
    const app = createApp(App);
    
    // Register global components
    app.component('base-card', BaseCard);
    app.component('base-button', BaseButton);
    app.component('tabs-wrapper', TabsWrapper);
    
    app.mount('#todo');
}
```

**Blade Mount Point:**
```blade
{{-- resources/views/sections/lists/show.blade.php --}}
<h1>{{ $list->name }}</h1>
<div id="todo" data-list-id="{{ $list->id }}"></div>
```

**Why This Pattern:**
- Conditional mounting (Vue only loads on specific pages)
- Data attributes pass server data to Vue
- No server-side rendering needed
- Progressive enhancement approach

### 2. Component Communication

**Emits Pattern (Vue 3 best practice):**
```vue
<script>
export default {
    emits: ['add-item', 'complete-task', 'activate-task', 'modify-task'],
    methods: {
        addItem(){
            this.$emit('add-item', this.task);
            this.task = '';
        }
    }
}
</script>
```

**Parent-Child Data Flow:**
```vue
<!-- Parent (App.vue) -->
<task-item 
    v-for="task in displayedTasks" 
    :key="task.id"
    :id="task.id"
    :task="task.title"
    :complete="task.complete"
    @complete-task="completeTask"
    @activate-task="activateTask"
    @modify-task="modifyTask">
</task-item>
```

### 3. State Management

**No Vuex/Pinia** - Uses component-level state with props/emits:

```vue
<script>
export default {
    data(){
        return {
            activeList: 'pending',
            listId: document.getElementById("todo").getAttribute('data-list-id'),
            tasks: [],
            modalTask: null
        }
    },
    computed: {
        displayedTasks(){
            if(this.activeList == 'pending'){
                return this.tasks.filter(task => task.complete === false);
            } else {
                return this.tasks.filter(task => task.complete === true);
            }
        },
        getCompletedTasks(){
            return this.tasks.filter(task => task.complete === true).length;
        },
        getPendingTasks(){
            return this.tasks.filter(task => task.complete === false).length;
        }
    }
}
</script>
```

**Pattern Benefits:**
- Simple for small apps
- No boilerplate
- Easy to understand data flow

**When to Consider Vuex/Pinia:**
- Multiple list views simultaneously
- Cross-component state sharing
- Complex state mutations

### 4. API Communication

**Axios Pattern:**
```javascript
// POST requests
window.axios.post("/xhr/v1/task", {
    title: task,
    list: this.listId
}).then((response) => {
    console.log("task added!");
});

// GET requests on mount
mounted(){
    window.axios.get("/xhr/v1/list/" + this.listId)
        .then((response) => {
            response.data.forEach(element => {
                // Type coercion for boolean values
                if(element.complete == "0") element.complete = false;
                if(element.complete == "1") element.complete = true;
                this.tasks.push(element);
            });
        });
}
```

**Important:** Type coercion needed because database returns strings.

### 5. Real-Time Updates with Laravel Echo

**Setup (bootstrap.js):**
```javascript
import Echo from 'laravel-echo';
window.Pusher = require('pusher-js');

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: process.env.MIX_PUSHER_APP_KEY,
    cluster: process.env.MIX_PUSHER_APP_CLUSTER,
    forceTLS: true
});
```

**Subscription Pattern (created hook):**
```javascript
created(){
    window.Echo.private('list.' + this.listId)
        .listen('TaskUpdated', (event) => {
            if(event.list == this.listId){
                const taskIndex = this.tasks.findIndex(task => task.id === event.task);
                if(event.complete == 1) this.tasks[taskIndex].complete = true;
                if(event.complete == 0) this.tasks[taskIndex].complete = false;
            }
        })
        .listen('TaskRenamed', (event) => {
            if(event.list == this.listId){
                const taskIndex = this.tasks.findIndex(task => task.id === event.task);
                this.tasks[taskIndex].title = event.title;
                this.modalTask = null;
            }
        })
        .listen('TaskCreated', (event) => {
            this.tasks.unshift({
                id: event.id,
                title: event.title,
                complete: false
            });
        })
        .listen('TaskDeleted', (event) => {
            const taskIndex = this.tasks.findIndex(task => task.id === event.id);
            this.tasks.splice(taskIndex, 1);
            this.modalTask = null;
        });
}
```

**Key Points:**
- Private channel per list: `list.{id}`
- Multiple event listeners on same channel
- Direct state mutation (acceptable in Vue 3 Options API)
- List ID validation to prevent cross-list updates

### 6. Mobile Interaction Pattern

**Long-Press Gesture:**
```vue
<template>
    <div 
        @touchend="touchEnd($event)" 
        @touchstart="touchStart($event)"
        @mouseup="touchEnd($event)"
        @mousedown="touchStart($event)">
        <p>{{ task }}</p>
        <div>
            <base-button v-if="complete" @click="activateTask(id)">Undo</base-button>
            <base-button v-else @click="completeTask(id)">Done</base-button>
        </div>
    </div>
</template>

<script>
export default{
    data(){
        return {
            touchStartTimeStamp: 0,
        }
    },
    methods: {
        touchStart(event){
            this.touchStartTimeStamp = event.timeStamp;
        },
        touchEnd(event){
            if(event.timeStamp - this.touchStartTimeStamp > 800){
                this.$emit('modify-task', this.id);
            }
        }
    }
}
</script>
```

**Why This Pattern:**
- 800ms threshold for long-press detection
- Works on both touch and mouse events
- Prevents accidental modifications
- Mobile-first design consideration

### 7. Component Style Patterns

**Scoped Styles:**
```vue
<style scoped>
div{
    display: flex;
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
}
div:not(:last-of-type){
    border-bottom: 1px solid white;
}
p{
    margin: 0;
    text-transform: capitalize;
    user-select: none;
}
</style>
```

**Benefits:**
- Prevents style leakage
- Component isolation
- No CSS class naming conflicts

---

## Database Design

### Schema Overview

**Database Engine:** MySQL (MariaDB compatible)

#### Users Table
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    privilege_id INT NOT NULL,  -- Added via migration
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

**Privilege Levels (config/user.php):**
- `0` - Normal user
- `1` - Super user (future use)
- `2` - Admin (full access, can manage users)

#### Task Lists Table (renamed from `lists`)
```sql
CREATE TABLE task_lists (  -- Renamed via migration
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NULL,     -- Added via migration
    data VARCHAR(255) NOT NULL, -- Legacy field, unused
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

**Note:** Table renamed from `lists` to `task_lists` but model still named `TaskList`.

#### Tasks Table
```sql
CREATE TABLE tasks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    complete BOOLEAN NOT NULL,
    list INT NOT NULL,          -- Foreign key (no constraint)
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

**Important:** `list` column is integer, references `task_lists.id` but **no foreign key constraint** defined.

### Migration Patterns

**Pattern 1: Additive Migrations**
```php
// 2022_07_31_151647_add_name_to_lists_table.php
public function up()
{
    Schema::table('lists', function (Blueprint $table) {
        $table->string('name')->nullable();
    });
}
```

**Pattern 2: Table Rename**
```php
// 2024_10_01_214355_rename_lists_table.php
public function up(): void
{
    Schema::rename('lists', 'task_lists');
}
```

**Best Practices in This Codebase:**
1. Separate migration per schema change
2. Always include `down()` method
3. Use explicit type hints (modern Laravel style)
4. Descriptive migration names with dates

### Improvement Opportunities

**1. Add Foreign Key Constraints:**
```php
Schema::table('tasks', function (Blueprint $table) {
    $table->foreignId('list')
          ->constrained('task_lists')
          ->cascadeOnDelete();
});
```

**2. Remove Legacy Fields:**
```php
Schema::table('task_lists', function (Blueprint $table) {
    $table->dropColumn('data'); // Unused field
});
```

**3. Add Soft Deletes:**
```php
$table->softDeletes();
```

**4. Add Indexes:**
```php
$table->index('list');  // On tasks table
$table->index('privilege_id');  // On users table
```

---

## Real-Time Broadcasting

### Event Architecture

**Location:** `app/Events/`

**Base Pattern:**
```php
<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;

class TaskCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $list;
    public $id;
    public $title;

    public function __construct($list, $id, $title)
    {
        $this->list = $list;
        $this->id = $id;
        $this->title = $title;
    }

    public function broadcastOn()
    {
        return new PrivateChannel("list.{$this->list}");
    }
}
```

### Event Types

| Event | When Fired | Data Broadcast |
|-------|-----------|----------------|
| `TaskCreated` | New task added | `list`, `id`, `title` |
| `TaskUpdated` | Task completion toggled | `list`, `id`, `complete` |
| `TaskRenamed` | Task title changed | `list`, `id`, `title` |
| `TaskDeleted` | Task removed | `list`, `id` |

**Design Decision:** Separate events for different update types enables:
- Granular frontend handling
- Specific UI updates (no full re-render)
- Clearer intent in code
- Easier debugging

### Channel Authorization

**Location:** `routes/channels.php`

```php
Broadcast::channel('list.{id}', function($user, $id) {
    return $user != null;
});
```

**Current Logic:** Any authenticated user can subscribe to any list.

**Improvement:** Add ownership/membership checks:
```php
Broadcast::channel('list.{id}', function($user, $id) {
    return $user->canAccessList($id);
});
```

### Broadcasting Configuration

**Pusher Setup (config/broadcasting.php):**
```php
'pusher' => [
    'driver' => 'pusher',
    'key' => env('PUSHER_APP_KEY'),
    'secret' => env('PUSHER_APP_SECRET'),
    'app_id' => env('PUSHER_APP_ID'),
    'options' => [
        'host' => env('PUSHER_HOST'),
        'port' => env('PUSHER_PORT', 443),
        'scheme' => env('PUSHER_SCHEME', 'https'),
        'encrypted' => true,
        'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
    ],
],
```

**Key Feature:** Flexible host/port configuration enables self-hosted Pusher alternatives (e.g., Laravel Reverb, Soketi).

### Broadcasting Flow

```
1. User Action (Frontend)
   ↓
2. XHR Request to Controller
   ↓
3. Database Update
   ↓
4. broadcast(new Event(...))
   ↓
5. Pusher/WebSocket Server
   ↓
6. Echo.listen() in Frontend
   ↓
7. Local State Update
   ↓
8. Vue Reactivity Updates UI
```

---

## Authentication & Authorization

### Authentication System

**Provider:** Laravel UI (Bootstrap scaffolding)

**Setup:**
```php
// routes/web.php
Auth::routes(['register' => false]);  // Registration disabled
```

**User Creation:** Admin-only via GUI or CLI command:
```bash
ddev php artisan haxor:create-admin
```

**Middleware Protection:**
```php
Route::middleware('auth')->group(function() {
    // All protected routes
});
```

### Authorization System

**Pattern:** Policy-based with Gate authorization

**Policy Registration:** Manual in `AuthServiceProvider`:
```php
protected $policies = [
    // Policies not auto-discovered
];
```

**Usage in Controllers:**
```php
Gate::authorize('viewAny', User::class);
Gate::authorize('view', $list);
Gate::authorize('create', User::class);
```

### TaskListPolicy

**Location:** `app/Policies/TaskListPolicy.php`

**Current Implementation:** Allows all authenticated users for all actions:
```php
public function viewAny(User $user): bool
{
    return true;
}

public function view(User $user, TaskList $list): bool
{
    return true;
}

public function create(User $user): bool
{
    return true;
}
```

**Improvement:** Add list ownership:
```php
public function view(User $user, TaskList $list): bool
{
    return $user->id === $list->user_id || $list->shared_with->contains($user);
}
```

### UserPolicy

**Location:** `app/Policies/UserPolicy.php`

**Implementation:** Admin-only access (privilege_id == 2):
```php
private $admin = 2;

public function viewAny(User $authUser): bool
{
    return $authUser->privilege_id == $this->admin;
}

public function create(User $authUser): bool
{
    return $authUser->privilege_id == $this->admin;
}
```

**Best Practice:** Use named constant:
```php
const ADMIN_PRIVILEGE = 2;

public function viewAny(User $authUser): bool
{
    return $authUser->privilege_id === self::ADMIN_PRIVILEGE;
}
```

### Privilege System

**Configuration:** `config/user.php`
```php
return [
    'privilege' => [
        0 => 'Normal',
        1 => 'Super',
        2 => 'Admin',
    ]
];
```

**Usage:**
```php
$user->privilege_id;  // Integer value
config('user.privilege')[$user->privilege_id];  // String label
```

**Improvement:** Create an Enum (PHP 8.1+ backed enum):
```php
// app/Enums/UserPrivilege.php
enum UserPrivilege: int
{
    case Normal = 0;
    case Super = 1;
    case Admin = 2;
    
    public function label(): string
    {
        return match($this) {
            self::Normal => 'Normal',
            self::Super => 'Super',
            self::Admin => 'Admin',
        };
    }
}
```

---

## Routing Conventions

### Route Organization

**Primary File:** `routes/web.php` (handles both views and API)
**Secondary:** `routes/api.php` (minimal usage)

### Route Groups

**1. Authentication Routes:**
```php
Auth::routes(['register' => false]);
```

**2. XHR/API Routes:**
```php
Route::middleware('auth')->group(function() {
    Route::prefix('xhr')->group(function () {
        Route::prefix('v1')->group(function () {
            Route::get('lists', [TaskListXhrController::class, 'index']);
            Route::get('list/{id}', [TaskListXhrController::class, 'show']);
            Route::get('tasks', [TasksXhrController::class, 'index']);
            Route::post('task', [TasksXhrController::class, 'create']);
            Route::post('task/{id}/edit', [TasksXhrController::class, 'update']);
            Route::post('task/{id}/delete', [TasksXhrController::class, 'delete']);
        });
    });
});
```

**3. View Routes:**
```php
Route::middleware('auth')->group(function() {
    Route::get('home', [HomeController::class, 'index'])->name('home');
    Route::get('lists', [TaskListController::class, 'index'])->name('lists');
    Route::post('list', [TaskListController::class, 'create']);
    Route::get('list/{id}', [TaskListController::class, 'show']);
    Route::get('users', [UsersController::class, 'index'])->name('users');
    Route::post('user', [UsersController::class, 'create']);
});
```

### Complete Route List

```
GET|HEAD   /                                  → redirect to home
GET|HEAD   home            → home             → HomeController@index
GET|HEAD   lists           → lists            → TaskListController@index
POST       list                               → TaskListController@create
GET|HEAD   list/{id}                          → TaskListController@show
GET|HEAD   users           → users            → UsersController@index
POST       user                               → UsersController@create

GET|HEAD   login           → login            → Auth\LoginController@showLoginForm
POST       login                              → Auth\LoginController@login
POST       logout          → logout           → Auth\LoginController@logout

GET|HEAD   xhr/v1/lists                       → TaskListXhrController@index
GET|HEAD   xhr/v1/list/{id}                   → TaskListXhrController@show
GET|HEAD   xhr/v1/tasks                       → TasksXhrController@index
POST       xhr/v1/task                        → TasksXhrController@create
POST       xhr/v1/task/{id}/edit              → TasksXhrController@update
POST       xhr/v1/task/{id}/delete            → TasksXhrController@delete

GET|HEAD   api/user                           → Sanctum auth check
POST       broadcasting/auth                  → BroadcastController@authenticate
```

### Routing Patterns

**1. Named Routes:**
```php
Route::get('home', [HomeController::class, 'index'])->name('home');
```

**Usage in Blade:**
```blade
<a href="{{ route('home') }}">Dashboard</a>
```

**2. Route Parameters:**
```php
Route::get('list/{id}', [TaskListController::class, 'show']);
```

**3. HTTP Verbs:**
- `GET` - Retrieve data
- `POST` - Create/Update/Delete (REST not strictly followed)

**Improvement:** Use RESTful resource routes:
```php
Route::resource('tasks', TaskController::class)->only([
    'index', 'store', 'update', 'destroy'
]);
```

---

## Code Style & Standards

### PHP Conventions

**PSR-4 Autoloading:**
```json
{
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    }
}
```

**Type Hints:**
```php
// Use explicit return types (modern Laravel migration pattern)
public function up(): void
{
    // ...
}

// Parameter type hints
public function create(Request $request)
{
    // ...
}

// Return type hints on models
public function tasks(): HasMany
{
    return $this->hasMany(Task::class);
}
```

**DocBlocks:**
```php
/**
 * The name and signature of the console command.
 *
 * @var string
 */
protected $signature = 'haxor:create-admin';
```

### Naming Conventions

| Type | Convention | Example |
|------|-----------|---------|
| Controllers | PascalCase + Controller suffix | `TaskListController` |
| Models | Singular PascalCase | `Task`, `TaskList`, `User` |
| Database Tables | Plural snake_case | `tasks`, `task_lists`, `users` |
| Methods | camelCase | `completeTask`, `showTasks` |
| Variables | camelCase | `$taskIndex`, `$listId` |
| Events | PascalCase | `TaskCreated`, `TaskUpdated` |
| Policies | Model name + Policy | `TaskListPolicy`, `UserPolicy` |
| Commands | Namespace:command-name | `haxor:create-admin` |
| Routes (named) | dot.notation | `home`, `lists`, `users` |

### Laravel Pint

**Code Formatter:** Laravel Pint 1.33.0

**Usage:**
```bash
ddev exec vendor/bin/pint          # Fix all files
ddev exec vendor/bin/pint --dirty  # Fix only changed files
# Or shorter:
vendor/bin/pint          # Works from host if composer bin is in PATH
```

**Configuration:** Uses Laravel preset (PSR-12 based)

**Best Practice:** Run before committing:
```bash
vendor/bin/pint --dirty
```

### JavaScript/Vue Conventions

**Component Files:** PascalCase
- `AddTask.vue`
- `BaseButton.vue`
- `TaskItem.vue`

**Template Usage:** kebab-case
```vue
<add-task @add-item="addTask"></add-task>
<base-button @click="completeTask">Done</base-button>
```

**Props/Emits:** kebab-case in templates, camelCase in code
```vue
<template>
    <task-item :task-id="id" @complete-task="handleComplete" />
</template>

<script>
export default {
    props: ['taskId'],
    emits: ['completeTask']
}
</script>
```

**Methods:** camelCase
```javascript
methods: {
    completeTask(taskId) { },
    touchEnd(event) { }
}
```

---

## Development Workflow

### Initial Setup

**Option 1: DDev (Recommended - Primary Development Environment)**
```bash
ddev start
ddev composer install
ddev npm install
ddev php artisan migrate
ddev php artisan key:generate
ddev php artisan haxor:create-admin
```

**IMPORTANT:** This project uses DDev as its primary development environment. All PHP and Artisan commands should be prefixed with `ddev` to run in the correct container context.

**Option 2: Standard (Not Recommended)**
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan haxor:create-admin
```

### Database Configuration

**MySQL/MariaDB Setup:**
```sql
-- Create database
CREATE DATABASE todohaxor;

-- Local user
CREATE USER todohaxor@localhost IDENTIFIED BY 'todohaxor';
GRANT ALL PRIVILEGES ON todohaxor.* TO todohaxor@localhost;

-- WSL/Remote user
CREATE USER todohaxor@'%' IDENTIFIED BY 'todohaxor';
GRANT ALL PRIVILEGES ON todohaxor.* TO todohaxor@'%';

FLUSH PRIVILEGES;
```

**.env Configuration:**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=todohaxor
DB_USERNAME=todohaxor
DB_PASSWORD=todohaxor
```

### Pusher/WebSocket Configuration

**.env Settings:**
```env
BROADCAST_DRIVER=pusher

PUSHER_APP_ID=your-app-id
PUSHER_APP_KEY=your-app-key
PUSHER_APP_SECRET=your-app-secret
PUSHER_HOST=your-host
PUSHER_PORT=443
PUSHER_SCHEME=https
```

**Alternative Providers:**
- Pusher (cloud, paid)
- Laravel Reverb (self-hosted, free)
- Soketi (self-hosted, free)
- Ably (cloud alternative)

### Build Commands

**Development:**
```bash
npm run dev      # Laravel Mix watch mode
# OR
composer run dev # If configured in composer.json
```

**Production:**
```bash
npm run prod     # Production build with minification
```

**Troubleshooting:**
If frontend changes don't appear:
```bash
npm run build    # Force rebuild
php artisan view:clear
php artisan cache:clear
```

### Custom Artisan Commands

**1. Create Admin User:**
```bash
ddev php artisan haxor:create-admin
```
Interactive prompts for:
- Username
- Email
- Password
- Confirmation

**2. List All Users:**
```bash
ddev php artisan haxor:list-users
```

### Cache Management

**Clear All Caches:**
```bash
ddev php artisan cache:clear
ddev php artisan config:clear
ddev php artisan view:clear
ddev php artisan route:clear
```

**Optimize for Production:**
```bash
ddev php artisan config:cache
ddev php artisan route:cache
ddev php artisan view:cache
```

---

## Testing Strategy

### Current State

**Test Framework:** PHPUnit 12.5.50

**Test Files:**
- `tests/Feature/ExampleTest.php` - Example feature test
- `tests/Unit/ExampleTest.php` - Example unit test

**Status:** Minimal test coverage (only examples)

### Running Tests

**IMPORTANT:** Always run tests in the DDev context.

**All Tests:**
```bash
ddev php artisan test --compact
```

**Specific File:**
```bash
ddev php artisan test tests/Feature/UserManagementTest.php --compact
```

**Filter by Name:**
```bash
ddev php artisan test --filter=testName --compact
```

**Configuration:**
- `phpunit.xml` - Local testing

### Recommended Test Coverage

**1. Feature Tests (Priority):**
```php
// tests/Feature/TaskManagementTest.php
class TaskManagementTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_authenticated_user_can_create_task()
    {
        $user = User::factory()->create();
        $list = TaskList::factory()->create();
        
        $response = $this->actingAs($user)
            ->postJson('/xhr/v1/task', [
                'title' => 'New Task',
                'list' => $list->id
            ]);
            
        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', [
            'title' => 'New Task',
            'list' => $list->id
        ]);
    }
    
    public function test_task_completion_broadcasts_event()
    {
        Event::fake();
        
        $user = User::factory()->create();
        $task = Task::factory()->create();
        
        $this->actingAs($user)
            ->postJson("/xhr/v1/task/{$task->id}/edit", [
                'complete' => 1
            ]);
            
        Event::assertDispatched(TaskUpdated::class);
    }
}
```

**2. Authorization Tests:**
```php
// tests/Feature/UserManagementTest.php
public function test_non_admin_cannot_access_users_page()
{
    $user = User::factory()->create(['privilege_id' => 0]);
    
    $response = $this->actingAs($user)->get('/users');
    
    $response->assertStatus(403);
}

public function test_admin_can_create_users()
{
    $admin = User::factory()->create(['privilege_id' => 2]);
    
    $response = $this->actingAs($admin)
        ->post('/user', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password'
        ]);
        
    $response->assertRedirect('/users');
}
```

**3. Broadcasting Tests:**
```php
// tests/Feature/RealTimeUpdatesTest.php
public function test_task_creation_broadcasts_to_list_channel()
{
    Event::fake();
    
    $user = User::factory()->create();
    $list = TaskList::factory()->create();
    
    $this->actingAs($user)
        ->postJson('/xhr/v1/task', [
            'title' => 'Broadcast Test',
            'list' => $list->id
        ]);
        
    Event::assertDispatched(function (TaskCreated $event) use ($list) {
        return $event->list === $list->id;
    });
}
```

**4. Unit Tests:**
```php
// tests/Unit/TaskModelTest.php
public function test_task_belongs_to_list()
{
    $task = new Task;
    $this->assertInstanceOf(BelongsTo::class, $task->taskList());
}
```

### Testing Best Practices

1. **Use Factories:** Create test data via factories, not manual instantiation
2. **RefreshDatabase:** Use trait for database tests
3. **Descriptive Names:** `test_authenticated_user_can_create_task`
4. **Arrange-Act-Assert:** Clear test structure
5. **Test Edge Cases:** Empty inputs, invalid data, unauthorized access
6. **Mock External Services:** Pusher, email, etc.

---

## Deployment

### CI/CD Pipeline

**Jenkins Integration:**
- `Jenkinsfile` - Pipeline configuration
- `deploy.sh` - Deployment script

**Typical Pipeline Stages:**
1. Checkout code
2. Install dependencies (`composer install --no-dev`)
3. Run tests (`php artisan test`)
4. Build assets (`npm run prod`)
5. Run migrations (`php artisan migrate --force`)
6. Clear caches
7. Restart queue workers

### Deployment Checklist

**Pre-Deployment:**
- [ ] Run full test suite
- [ ] Run Laravel Pint
- [ ] Update `.env` with production values
- [ ] Build production assets (`npm run prod`)
- [ ] Backup database

**Deployment:**
```bash
# 1. Pull latest code
git pull origin main

# 2. Install dependencies
composer install --no-dev --optimize-autoloader
npm install --production

# 3. Build assets
npm run prod

# 4. Run migrations
php artisan migrate --force

# 5. Clear and cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Restart services
php artisan queue:restart
supervisorctl restart laravel-worker:*

# 7. Set permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

**Post-Deployment:**
- [ ] Verify application loads
- [ ] Test critical user flows
- [ ] Monitor error logs
- [ ] Check WebSocket connections

### Environment Configuration

**Production .env:**
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://todo.haxor.no

DB_CONNECTION=mysql
DB_HOST=db-host
DB_DATABASE=production_db
DB_USERNAME=production_user
DB_PASSWORD=secure_password

BROADCAST_DRIVER=pusher
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

PUSHER_APP_ID=production-id
PUSHER_APP_KEY=production-key
PUSHER_APP_SECRET=production-secret
```

---

## Common Patterns

### 1. Cache-Busting Pattern

**Implementation:**
```blade
@php
   $cachebust = "1.0.2";
@endphp

<link href="{{ asset('css/app.css') }}?v={{$cachebust}}" rel="stylesheet">
<script src="{{ asset('js/app.js') }}?v={{$cachebust}}"></script>
```

**Usage:** Increment version after asset changes to force browser reload.

### 2. Data Attribute Pattern

**Passing Data to Vue:**
```blade
<div id="todo" data-list-id="{{ $list->id }}"></div>
```

```javascript
data(){
    return {
        listId: document.getElementById("todo").getAttribute('data-list-id')
    }
}
```

### 3. Blade Stack Pattern

**Define Stack in Layout:**
```blade
<head>
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @yield('content')
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
```

**Push to Stack in View:**
```blade
@extends('layouts.app')

@section('content')
    <!-- Content -->
@endsection

@push('styles')
    <style>/* Page-specific styles */</style>
@endpush

@push('scripts')
    <script>/* Page-specific scripts */</script>
@endpush
```

### 4. Conditional Component Mounting

**Pattern:**
```javascript
const todoList = document.getElementById('todo');
if(todoList){
    const app = createApp(App);
    app.mount('#todo');
}
```

**Why:** Prevents errors when element doesn't exist on page.

### 5. Type Coercion from Database

**Pattern:**
```javascript
response.data.forEach(element => {
    if(element.complete == "0") element.complete = false;
    if(element.complete == "1") element.complete = true;
    this.tasks.push(element);
});
```

**Why:** MySQL returns booleans as strings ("0"/"1").

---

## Improvement Recommendations

### High Priority

**1. Define Eloquent Relationships**
```php
// Current: Direct queries
$tasks = Task::where('list', $id)->get();

// Better: Relationships
$tasks = $list->tasks;
```

**2. Create Form Request Classes**
```php
// Current: Inline validation
$validated = $request->validate([...]);

// Better: Form Requests
class StoreTaskRequest extends FormRequest { }
```

**3. Add Comprehensive Tests**
- Feature tests for all CRUD operations
- Authorization tests for policies
- Broadcasting tests for real-time events
- Edge case handling

**4. Register Policies in AuthServiceProvider**
```php
protected $policies = [
    Task::class => TaskPolicy::class,
    TaskList::class => TaskListPolicy::class,
    User::class => UserPolicy::class,
];
```

**5. Add Foreign Key Constraints**
```php
$table->foreignId('list')
      ->constrained('task_lists')
      ->cascadeOnDelete();
```

### Medium Priority

**6. Migrate to RESTful Resource Controllers**
```php
Route::resource('tasks', TaskController::class);
```

**7. Implement API Resources**
```php
class TaskResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'complete' => (bool) $this->complete,
            'list_id' => $this->list,
        ];
    }
}
```

**8. Add Service Layer**
```php
class TaskService
{
    public function createTask(array $data): Task
    {
        $task = Task::create($data);
        broadcast(new TaskCreated($task));
        return $task;
    }
}
```

**9. Create UserPrivilege Enum**
```php
enum UserPrivilege: int
{
    case Normal = 0;
    case Super = 1;
    case Admin = 2;
}
```

**10. Add Explicit Event-Listener Mappings**
```php
protected $listen = [
    TaskCreated::class => [
        NotifyListMembers::class,
        LogTaskActivity::class,
    ],
];
```

### Low Priority

**11. Remove Legacy Fields**
```php
Schema::table('task_lists', function (Blueprint $table) {
    $table->dropColumn('data');
});
```

**12. Standardize Build Tools**
Choose Vite (remove Laravel Mix) for modern tooling.

**13. Add Soft Deletes**
```php
use SoftDeletes;
```

**14. Implement Structured Logging**
```php
Log::channel('tasks')->info('Task created', [
    'task_id' => $task->id,
    'user_id' => $user->id
]);
```

**15. Add Rate Limiting on XHR Endpoints**
```php
Route::middleware(['auth', 'throttle:60,1'])->group(function() {
    // XHR routes
});
```

**16. Migrate to Composition API**
Consider Vue 3 Composition API for better TypeScript support and code organization.

**17. Add TypeScript**
Migrate Vue components to TypeScript for type safety.

**18. Implement List Ownership/Sharing**
Add user_id column to task_lists and sharing pivot table.

**19. Add Task Ordering**
Add `order` column for custom task sorting.

**20. Implement WebSocket Presence**
Show who's currently viewing each list.

---

## Quick Reference

### Artisan Commands

**IMPORTANT:** Always prefix commands with `ddev` when working in this project.

```bash
# Custom Commands
ddev php artisan haxor:create-admin      # Create admin user
ddev php artisan haxor:list-users        # List all users

# Standard Commands
ddev php artisan migrate                 # Run migrations
ddev php artisan migrate:fresh --seed    # Fresh migrations with seeds
ddev php artisan tinker                  # Interactive shell
ddev php artisan test                    # Run tests
ddev php artisan test --compact          # Run tests with compact output
ddev php artisan serve                   # Development server (not needed in DDev)
ddev php artisan queue:work              # Process queue jobs

# Cache Management
ddev php artisan cache:clear
ddev php artisan config:clear
ddev php artisan view:clear
ddev php artisan route:clear

# Optimization
ddev php artisan config:cache
ddev php artisan route:cache
ddev php artisan view:cache
ddev php artisan optimize
```

### XHR API Endpoints

```
GET  /xhr/v1/lists              # Get all lists
GET  /xhr/v1/list/{id}          # Get tasks for list
GET  /xhr/v1/tasks              # Get all tasks
POST /xhr/v1/task               # Create task
POST /xhr/v1/task/{id}/edit     # Update task
POST /xhr/v1/task/{id}/delete   # Delete task
```

### Broadcasting Channels

```
private-list.{id}               # Task updates for specific list
```

### Configuration Keys

```
user.privilege.0                # Normal user label
user.privilege.1                # Super user label
user.privilege.2                # Admin user label
broadcasting.default            # Broadcasting driver
database.default                # Default database connection
```

---

## Architecture Decision Records (ADRs)

### ADR 1: Separate View and XHR Controllers

**Context:** Need clear separation between web views and API endpoints.

**Decision:** Use separate controllers with naming convention:
- `{Resource}Controller` for views
- `{Resource}XhrController` for JSON responses

**Consequences:**
- ✅ Clear code organization
- ✅ Easy to locate logic
- ✅ Consistent authorization patterns
- ❌ More files to manage

### ADR 2: Inline Validation vs Form Requests

**Current State:** Inline validation in controllers

**Rationale:** Simpler for small application, fewer files

**Future:** Migrate to Form Requests as complexity grows

### ADR 3: Vue Options API vs Composition API

**Decision:** Options API

**Rationale:**
- Simpler for small components
- Team familiarity
- No TypeScript requirement

**Future:** Consider Composition API for complex state management

### ADR 4: No Eloquent Relationships Defined

**Current State:** Direct queries using `where()` clauses

**Rationale:** Intentionally simple for rapid development

**Recommendation:** Add relationships for better query optimization

### ADR 5: Broadcasting at Controller Level

**Decision:** Fire events immediately after database operations in controllers

**Rationale:**
- Simple implementation
- Immediate feedback
- No queue delays

**Alternative:** Event listeners for decoupled architecture

---

## Troubleshooting Guide

### Frontend Changes Not Appearing

**Symptoms:** JavaScript/CSS changes don't reflect in browser

**Solutions:**
```bash
# Option 1: Rebuild assets
npm run build

# Option 2: Clear Laravel caches
ddev php artisan view:clear
ddev php artisan cache:clear

# Option 3: Hard refresh browser
Ctrl + Shift + R (Windows/Linux)
Cmd + Shift + R (Mac)
```

### WebSocket Connection Errors

**Symptoms:** Real-time updates not working

**Check:**
1. Pusher credentials in `.env`
2. JavaScript console for connection errors
3. Broadcasting driver configuration
4. Firewall rules for WebSocket ports

**Debug:**
```javascript
// In browser console
Echo.connector.pusher.connection.bind('state_change', function(states) {
    console.log('State changed', states);
});
```

### Database Connection Issues

**Symptoms:** "SQLSTATE[HY000] [2002]" errors

**Solutions:**
```bash
# Check DDev status
ddev status

# Restart DDev if needed
ddev restart

# Test connection from inside container
ddev mysql

# Verify .env settings
ddev php artisan config:clear
ddev php artisan config:cache
```

### Authentication Not Working

**Symptoms:** Redirected to login on protected routes

**Check:**
1. Session driver configuration
2. Session cookie settings
3. CSRF token presence

**Debug:**
```php
// Check auth state
dd(auth()->check(), auth()->user());
```

### Migration Errors

**Symptoms:** Migration fails with constraint errors

**Solutions:**
```bash
# Fresh migrations (WARNING: destroys data)
ddev php artisan migrate:fresh

# Rollback specific migration
ddev php artisan migrate:rollback --step=1

# Check migration status
ddev php artisan migrate:status
```

---

## Glossary

| Term | Definition |
|------|------------|
| **XHR** | XMLHttpRequest - AJAX API requests returning JSON |
| **Pusher** | WebSocket service provider for real-time features |
| **Echo** | Laravel's JavaScript library for WebSockets |
| **DDev** | Docker-based local development environment |
| **Pint** | Laravel's code style fixer based on PHP CS Fixer |
| **Sanctum** | Laravel's API token authentication system |
| **Privilege** | User access level (Normal, Super, Admin) |
| **Task List** | Collection of tasks (renamed from "lists") |
| **Broadcasting** | Real-time event distribution system |
| **Policy** | Authorization logic for model operations |
| **Gate** | Authorization checkpoint in code |

---

## Additional Resources

### Laravel Documentation
- [Laravel 13 Upgrade Guide](https://laravel.com/docs/13.x/upgrade)
- [Broadcasting Documentation](https://laravel.com/docs/13.x/broadcasting)
- [Authorization Documentation](https://laravel.com/docs/13.x/authorization)

### Vue.js Documentation
- [Vue 3 Guide](https://vuejs.org/guide/introduction.html)
- [Options API Reference](https://vuejs.org/api/options-state.html)
- [Event Handling](https://vuejs.org/guide/essentials/event-handling.html)

### Related Technologies
- [Laravel Echo Documentation](https://laravel.com/docs/13.x/broadcasting#client-side-installation)
- [Pusher Documentation](https://pusher.com/docs)
- [Bootstrap 5 Documentation](https://getbootstrap.com/docs/5.1)

---

**Document Version:** 2.0.0  
**Last Review:** January 26, 2026  
**Next Review:** As needed with major changes

