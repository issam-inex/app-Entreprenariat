<?php

namespace Tests\Feature;

use App\Models\Mission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_projects_with_the_same_company_share_messages_even_after_withdrawal(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $company = User::factory()->create(['role' => 'company', 'status' => 'verified']);
        $other = User::factory()->create(['role' => 'company', 'status' => 'verified']);
        $mission = new Mission(['title' => 'Projet', 'description' => 'Description', 'duration' => 'Une semaine', 'skills' => 'Design']);
        $mission->forceFill(['company_id' => $company->id, 'status' => 'published'])->save();
        $second = $mission->replicate();
        $second->save();
        $unrelated = $mission->replicate()->forceFill(['company_id' => $other->id]);
        $unrelated->save();
        $this->actingAs($student);
        foreach ([$mission, $second, $unrelated] as $project) {
            $this->postJson("/api/v1/missions/{$project->id}/applications")->assertOk();
        }
        $firstPath = "/api/v1/missions/{$mission->id}/applications/{$student->id}/messages";
        $secondPath = "/api/v1/missions/{$second->id}/applications/{$student->id}/messages";
        $this->getJson($secondPath)->assertJsonPath('can_send', false);
        $this->postJson($secondPath, ['body' => 'Premier message étudiant'])->assertForbidden();
        $this->actingAs($company)->getJson($firstPath)->assertJsonPath('can_send', true);
        $this->actingAs($company)->postJson($firstPath, ['body' => 'Bonjour'])->assertCreated();
        $unread = '/api/v1/messages/unread';
        $this->getJson($unread)->assertJsonPath('total', 0);
        $message = $this->actingAs($student)->getJson($secondPath)->assertJsonPath('messages.0.body', 'Bonjour')
            ->assertJsonPath('messages.0.read', false)->assertJsonPath('can_send', true)->json('messages.0.id');
        $this->getJson($unread)->assertJsonPath('total', 1)
            ->assertJsonPath('conversations.0.peer_id', $company->id)->assertJsonPath('conversations.0.count', 1);
        $this->actingAs($company)->postJson("$firstPath/read", ['through_id' => $message])->assertNotFound();
        $this->actingAs($student)->postJson("$secondPath/read", ['through_id' => $message])->assertOk();
        $this->getJson($unread)->assertJsonPath('total', 0);
        $this->actingAs($company)->getJson($firstPath)->assertJsonPath('messages.0.read', true);
        $this->actingAs($student);
        $this->getJson("/api/v1/missions/{$unrelated->id}/applications/{$student->id}/messages")->assertJsonCount(0, 'messages');
        $this->deleteJson("/api/v1/missions/{$mission->id}/applications/me")->assertOk();
        $this->getJson($firstPath)->assertNotFound();
        $this->getJson($secondPath)->assertJsonPath('messages.0.body', 'Bonjour');
        $file = UploadedFile::fake()->create('plan.pdf', 4, 'application/pdf');
        $this->post($secondPath, ['attachment' => $file], ['Accept' => 'application/json'])->assertCreated();
        $messageId = $this->getJson($secondPath)->assertJsonPath('messages.0.attachment_name', 'plan.pdf')
            ->assertJsonMissingPath('messages.0.attachment_path')->json('messages.0.id');
        $this->actingAs($company)->get("$secondPath/$messageId/attachment")->assertDownload("message-$messageId.pdf");
        $this->actingAs($student)->getJson("/api/v1/missions/{$unrelated->id}/applications/{$student->id}/messages/$messageId/attachment")
            ->assertNotFound();
        Storage::disk('local')->assertExists('message-attachments/'.$file->hashName());
    }
}
