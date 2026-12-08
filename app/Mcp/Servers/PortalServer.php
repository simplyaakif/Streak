<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Academics\CreateBatchTool;
use App\Mcp\Tools\Academics\CreateCourseTool;
use App\Mcp\Tools\Academics\CreateLessonTool;
use App\Mcp\Tools\Academics\ListEnrollmentsTool;
use App\Mcp\Tools\Academics\UpdateBatchTool;
use App\Mcp\Tools\Academics\UpdateCourseTool;
use App\Mcp\Tools\Academics\UpdateLessonTool;
use App\Mcp\Tools\Finance\CreateAccountTool;
use App\Mcp\Tools\Finance\CreateRecoveryTool;
use App\Mcp\Tools\Finance\CreateTransferTool;
use App\Mcp\Tools\Finance\ListJournalEntriesTool;
use App\Mcp\Tools\Finance\ListTransfersTool;
use App\Mcp\Tools\Finance\UpdateAccountTool;
use App\Mcp\Tools\Finance\UpdateExpenseTool;
use App\Mcp\Tools\Finance\UpdateIncomeTool;
use App\Mcp\Tools\Finance\UpdateRecoveryTool;
use App\Mcp\Tools\Queries\UpdateQueryTool;
use App\Mcp\Tools\Registrations\ListWhatsappResponsesTool;
use App\Mcp\Tools\Registrations\SaveWhatsappResponseTool;
use App\Mcp\Tools\Staff\ListRolesTool;
use App\Mcp\Tools\Staff\ListUsersTool;
use App\Mcp\Tools\Students\CreateStudentTool;
use App\Mcp\Tools\Students\EnrollStudentTool;
use App\Mcp\Tools\Students\UpdateEnrollmentTool;
use App\Mcp\Tools\Students\UpdateStudentTool;
use App\Mcp\Tools\Academics\GetAttendanceTool;
use App\Mcp\Tools\Academics\ListBatchesTool;
use App\Mcp\Tools\Academics\ListCertificatesTool;
use App\Mcp\Tools\Academics\ListCoursesTool;
use App\Mcp\Tools\Academics\ListLessonsTool;
use App\Mcp\Tools\Dashboard\GetDashboardSummaryTool;
use App\Mcp\Tools\Finance\CreateExpenseTool;
use App\Mcp\Tools\Finance\CreateIncomeTool;
use App\Mcp\Tools\Finance\GetFinancialReportTool;
use App\Mcp\Tools\Finance\ListAccountsTool;
use App\Mcp\Tools\Finance\ListExpensesTool;
use App\Mcp\Tools\Finance\ListIncomesTool;
use App\Mcp\Tools\Finance\ListRecoveriesTool;
use App\Mcp\Tools\Finance\RecordRecoveryPaymentTool;
use App\Mcp\Tools\Queries\AddQueryFollowUpTool;
use App\Mcp\Tools\Queries\CreateQueryTool;
use App\Mcp\Tools\Queries\GetQueryTool;
use App\Mcp\Tools\Queries\ListQueryFollowUpsTool;
use App\Mcp\Tools\Queries\ListQueryStatusesTool;
use App\Mcp\Tools\Queries\SearchQueriesTool;
use App\Mcp\Tools\Registrations\ListOnlineRegistrationsTool;
use App\Mcp\Tools\Registrations\UpdateOnlineRegistrationStatusTool;
use App\Mcp\Tools\Staff\ListEmployeesTool;
use App\Mcp\Tools\Staff\ListTasksTool;
use App\Mcp\Tools\Students\GetStudentTool;
use App\Mcp\Tools\Students\SearchStudentsTool;
use App\Mcp\Tools\WhoAmITool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Ace Portal')]
#[Version('1.0.0')]
#[Instructions(<<<'MARKDOWN'
Ace Portal is the management system of Ace Institute (a training institute with campuses in Islamabad and Rawalpindi, Pakistan). Amounts are in Pakistani Rupees (Rs).

Vocabulary:
- Query: an admission lead/enquiry. Its timeline records each contact; "Admission" and "Rejected" close it.
- Student / Admission: an admitted student is enrolled in one or more batches. Admission status is Active, Completed, Frozen or Cancelled.
- Batch: a class group of a course with a class time. "Individual" batches are one-to-one classes.
- Recovery: one fee installment of an admission. Installment 1 is the admission fee.
- Accounts: cash, bank and wallet accounts. Paid recoveries, expenses and income post to the ledger automatically.

Guidelines:
- You only see tools your role permits. Call who-am-i if unsure.
- Look up ids with list/search tools instead of guessing.
- Before any tool that records money or changes data, state exactly what you will do and get the user's confirmation.
- Update tools only change the fields you pass; leave out anything that should stay the same.
- Deleting records and managing users, roles or permissions can only be done in the admin panel.
- Student and lead data is personal; only share it with the person you are assisting.
MARKDOWN)]
class PortalServer extends Server
{
    /**
     * @var array<int, class-string<\App\Mcp\Tools\PortalTool>>
     */
    public const TOOLS = [
        WhoAmITool::class,
        GetDashboardSummaryTool::class,

        SearchQueriesTool::class,
        GetQueryTool::class,
        ListQueryFollowUpsTool::class,
        ListQueryStatusesTool::class,
        CreateQueryTool::class,
        AddQueryFollowUpTool::class,
        UpdateQueryTool::class,

        ListOnlineRegistrationsTool::class,
        UpdateOnlineRegistrationStatusTool::class,
        ListWhatsappResponsesTool::class,
        SaveWhatsappResponseTool::class,

        SearchStudentsTool::class,
        GetStudentTool::class,
        CreateStudentTool::class,
        UpdateStudentTool::class,
        EnrollStudentTool::class,
        UpdateEnrollmentTool::class,

        ListCoursesTool::class,
        ListBatchesTool::class,
        GetAttendanceTool::class,
        ListLessonsTool::class,
        ListCertificatesTool::class,
        ListEnrollmentsTool::class,
        CreateCourseTool::class,
        UpdateCourseTool::class,
        CreateBatchTool::class,
        UpdateBatchTool::class,
        CreateLessonTool::class,
        UpdateLessonTool::class,

        ListRecoveriesTool::class,
        RecordRecoveryPaymentTool::class,
        CreateRecoveryTool::class,
        UpdateRecoveryTool::class,
        ListAccountsTool::class,
        CreateAccountTool::class,
        UpdateAccountTool::class,
        ListTransfersTool::class,
        CreateTransferTool::class,
        ListJournalEntriesTool::class,
        ListExpensesTool::class,
        CreateExpenseTool::class,
        UpdateExpenseTool::class,
        ListIncomesTool::class,
        CreateIncomeTool::class,
        UpdateIncomeTool::class,
        GetFinancialReportTool::class,

        ListEmployeesTool::class,
        ListTasksTool::class,
        ListUsersTool::class,
        ListRolesTool::class,
    ];

    protected array $tools = self::TOOLS;

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
