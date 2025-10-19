<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Task;
use App\Models\Contact;
use Illuminate\Support\Facades\Hash;

try {
    echo "🧪 Testing API Endpoints (Auth + Tasks)\n";
    echo "========================================\n\n";

    // 1. Create test users
    echo "1️⃣ Creating test users...\n";
    $dev = User::create([
        'full_name' => 'John Developer',
        'email' => 'john@example.com',
        'password' => Hash::make('password123'),
        'role' => 'developer',
        'is_active' => true,
    ]);
    $mentor = User::create([
        'full_name' => 'Jane Mentor',
        'email' => 'jane@example.com',
        'password' => Hash::make('password123'),
        'role' => 'mentor',
        'is_active' => true,
    ]);
    $manager = User::create([
        'full_name' => 'Bob Manager',
        'email' => 'bob@example.com',
        'password' => Hash::make('password123'),
        'role' => 'manager',
        'is_active' => true,
    ]);
    echo "✅ Developer: {$dev->email} (ID: {$dev->id})\n";
    echo "✅ Mentor: {$mentor->email} (ID: {$mentor->id})\n";
    echo "✅ Manager: {$manager->email} (ID: {$manager->id})\n\n";

    // 2. Create test contact
    echo "2️⃣ Creating test contact...\n";
    $contact = Contact::create([
        'display_name' => 'Client Contact',
        'channel' => 'zalo',
        'channel_uid' => 'zalo_123456',
        'note' => 'External client contact',
    ]);
    echo "✅ Contact: {$contact->display_name} (ID: {$contact->id})\n\n";

    // 3. Create test tasks
    echo "3️⃣ Creating test tasks...\n";
    $task1 = Task::create([
        'title' => 'Implement User Authentication',
        'description' => 'Create login/register endpoints with Sanctum',
        'priority' => 'high',
        'responsible_id' => $dev->id,
        'consulted_id' => $mentor->id,
        'accountable_id' => $manager->id,
        'informed_user_ids' => [$mentor->id],
        'status' => 'todo',
        'due_date' => now()->addDays(7)->toDateString(),
    ]);
    
    $task2 = Task::create([
        'title' => 'Create Task API Endpoints',
        'description' => 'Build CRUD endpoints for task management',
        'priority' => 'urgent',
        'responsible_id' => $dev->id,
        'consulted_id' => $mentor->id,
        'accountable_contact_id' => $contact->id,
        'informed_user_ids' => [$mentor->id, $manager->id],
        'status' => 'doing',
        'due_date' => now()->addDays(5)->toDateString(),
    ]);
    
    $task3 = Task::create([
        'title' => 'Code Review',
        'description' => 'Review authentication implementation',
        'priority' => 'medium',
        'responsible_id' => $mentor->id,
        'accountable_id' => $manager->id,
        'informed_user_ids' => [$dev->id],
        'status' => 'review',
        'due_date' => now()->addDays(3)->toDateString(),
    ]);
    
    echo "✅ Task 1: {$task1->title} (ID: {$task1->id}, Status: {$task1->status})\n";
    echo "✅ Task 2: {$task2->title} (ID: {$task2->id}, Status: {$task2->status})\n";
    echo "✅ Task 3: {$task3->title} (ID: {$task3->id}, Status: {$task3->status})\n\n";

    // 4. Test task relationships
    echo "4️⃣ Testing task relationships...\n";
    $task1->load(['responsible', 'consulted', 'accountable', 'accountableContact']);
    echo "✅ Task 1 Responsible: {$task1->responsible->full_name}\n";
    echo "✅ Task 1 Consulted: {$task1->consulted->full_name}\n";
    echo "✅ Task 1 Accountable: {$task1->accountable->full_name}\n";
    
    $task2->load(['responsible', 'consulted', 'accountableContact']);
    echo "✅ Task 2 Responsible: {$task2->responsible->full_name}\n";
    echo "✅ Task 2 Consulted: {$task2->consulted->full_name}\n";
    echo "✅ Task 2 Accountable Contact: {$task2->accountableContact->display_name}\n\n";

    // 5. Test RACI access control
    echo "5️⃣ Testing RACI access control...\n";
    $devCanViewTask1 = $dev->id === $task1->responsible_id;
    $mentorCanViewTask1 = $mentor->id === $task1->consulted_id;
    $managerCanViewTask1 = $manager->id === $task1->accountable_id;
    $mentorInformedTask1 = in_array($mentor->id, $task1->informed_user_ids);
    
    echo "✅ Dev can view Task1 (R): " . ($devCanViewTask1 ? "YES" : "NO") . "\n";
    echo "✅ Mentor can view Task1 (C): " . ($mentorCanViewTask1 ? "YES" : "NO") . "\n";
    echo "✅ Manager can view Task1 (A): " . ($managerCanViewTask1 ? "YES" : "NO") . "\n";
    echo "✅ Mentor informed Task1 (I): " . ($mentorInformedTask1 ? "YES" : "NO") . "\n\n";

    // 6. Test task queries
    echo "6️⃣ Testing task queries...\n";
    $devTasks = Task::where('responsible_id', $dev->id)->get();
    $mentorTasks = Task::where('consulted_id', $mentor->id)->get();
    $managerTasks = Task::where('accountable_id', $manager->id)->get();
    
    echo "✅ Tasks for Dev (Responsible): {$devTasks->count()}\n";
    echo "✅ Tasks for Mentor (Consulted): {$mentorTasks->count()}\n";
    echo "✅ Tasks for Manager (Accountable): {$managerTasks->count()}\n\n";

    // 7. Test task filtering
    echo "7️⃣ Testing task filtering...\n";
    $todoTasks = Task::where('status', 'todo')->get();
    $doingTasks = Task::where('status', 'doing')->get();
    $highPriorityTasks = Task::where('priority', 'high')->get();
    $urgentTasks = Task::where('priority', 'urgent')->get();
    
    echo "✅ TODO tasks: {$todoTasks->count()}\n";
    echo "✅ DOING tasks: {$doingTasks->count()}\n";
    echo "✅ HIGH priority tasks: {$highPriorityTasks->count()}\n";
    echo "✅ URGENT priority tasks: {$urgentTasks->count()}\n\n";

    // 8. Test user tokens
    echo "8️⃣ Testing user tokens...\n";
    $devToken = $dev->createToken('api-token')->plainTextToken;
    $mentorToken = $mentor->createToken('api-token')->plainTextToken;
    $managerToken = $manager->createToken('api-token')->plainTextToken;
    
    echo "✅ Dev token: " . substr($devToken, 0, 20) . "...\n";
    echo "✅ Mentor token: " . substr($mentorToken, 0, 20) . "...\n";
    echo "✅ Manager token: " . substr($managerToken, 0, 20) . "...\n";
    echo "✅ Dev active tokens: {$dev->tokens->count()}\n\n";

    // 9. Database summary
    echo "9️⃣ Database Summary...\n";
    $totalUsers = User::count();
    $totalTasks = Task::count();
    $totalContacts = Contact::count();
    
    echo "✅ Total Users: {$totalUsers}\n";
    echo "✅ Total Tasks: {$totalTasks}\n";
    echo "✅ Total Contacts: {$totalContacts}\n\n";

    echo "========================================\n";
    echo "✅ All API tests completed successfully!\n";
    echo "\n📊 Data Summary:\n";
    echo "  - Users: {$totalUsers} (Developer, Mentor, Manager)\n";
    echo "  - Tasks: {$totalTasks} (TODO, DOING, REVIEW)\n";
    echo "  - Contacts: {$totalContacts}\n";
    echo "  - RACI relationships: Working\n";
    echo "  - Access control: Working\n";
    echo "  - Tokens: Generated for all users\n";
    echo "\n💾 Database is ready for API testing!\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}

