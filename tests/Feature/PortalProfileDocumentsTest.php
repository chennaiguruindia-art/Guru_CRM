<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalProfileDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_required_documents_and_experience_letter_are_validated_conditionally(): void
    {
        $user = $this->createEmployeeUser();

        $this->actingAs($user)
            ->post(route('portal.profile.update'), [
                'phone' => '9876543210',
                'has_previous_experience' => '0',
            ])
            ->assertSessionHasErrors([
                'aadhaar_document',
                'bank_account_document',
                'degree_certificate',
                'marksheet',
            ])
            ->assertSessionDoesntHaveErrors('experience_letter');

        $this->actingAs($user)
            ->post(route('portal.profile.update'), [
                'phone' => '9876543210',
                'has_previous_experience' => '1',
                'aadhaar_document' => $this->pdf('aadhaar.pdf'),
                'bank_account_document' => $this->pdf('bank.pdf'),
                'degree_certificate' => $this->pdf('degree.pdf'),
                'marksheet' => $this->pdf('marksheet.pdf'),
            ])
            ->assertSessionHasErrors('experience_letter');
    }

    public function test_employee_documents_are_stored_privately_and_only_the_owner_can_download_them(): void
    {
        Storage::fake('local');
        $user = $this->createEmployeeUser();
        $otherUser = $this->createEmployeeUser();

        $this->actingAs($user)
            ->post(route('portal.profile.update'), [
                'phone' => '9876543210',
                'has_previous_experience' => '1',
                'aadhaar_document' => $this->pdf('aadhaar.pdf'),
                'bank_account_document' => $this->pdf('bank.pdf'),
                'experience_letter' => $this->pdf('experience.pdf'),
                'degree_certificate' => $this->pdf('degree.pdf'),
                'marksheet' => $this->pdf('marksheet.pdf'),
                'relieving_letter' => $this->pdf('relieving.pdf'),
                'previous_payslip_1' => $this->pdf('payslip-1.pdf'),
                'previous_payslip_2' => $this->pdf('payslip-2.pdf'),
                'previous_payslip_3' => $this->pdf('payslip-3.pdf'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $employee = $user->employee()->firstOrFail();
        Storage::disk('local')->assertExists($employee->aadhaar_document_path);
        Storage::disk('local')->assertExists($employee->bank_account_document_path);
        Storage::disk('local')->assertExists($employee->experience_letter_path);
        Storage::disk('local')->assertExists($employee->previous_payslip_3_path);

        $this->actingAs($user)
            ->get(route('portal.profile.documents.download', 'aadhaar'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($otherUser)
            ->get(route('portal.profile.documents.download', 'aadhaar'))
            ->assertNotFound();
    }

    private function createEmployeeUser(): User
    {
        $user = User::factory()->create();

        Employee::create([
            'employee_code' => Employee::generateCode(),
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'designation' => 'Staff',
        ]);

        return $user;
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 10, 'application/pdf');
    }
}
