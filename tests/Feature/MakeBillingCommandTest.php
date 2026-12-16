<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Tests\TestCase;
use Illuminate\Support\Facades\File;

class MakeBillingCommandTest extends TestCase
{
    public function test_it_scaffolds_the_billing_page(): void
    {
        $this->artisan('kinetix:make-billing')->assertSuccessful();

        $pagePath = resource_path('js/pages/Billing/Index.vue');

        $this->assertFileExists($pagePath);

        $contents = File::get($pagePath);
        $this->assertStringContainsString('KinetixPricingTable', $contents);
        $this->assertStringContainsString(':trial-available="trialAvailable"', $contents);
        // The trial and its days come before the plans, and no card is asked for
        // while every paid plan starts one.
        $this->assertStringContainsString('<KinetixTrialNotice v-if="trialAvailable && can.manage" :plans="plans" />', $contents);
        $this->assertLessThan(strpos($contents, '<KinetixPricingTable'), strpos($contents, '<KinetixTrialNotice'));
        $this->assertStringContainsString('plansNeedPaymentMethod(props.plans, props.trialAvailable)', $contents);
        $this->assertStringContainsString('v-if="showPayments"', $contents);
        // A used-up no-card trial is not advertised again.
        $this->assertStringContainsString(':show-plan-trials="!trialGeneric || trialAvailable"', $contents);
        $this->assertStringContainsString('KinetixPaymentMethods', $contents);
        $this->assertStringContainsString('KinetixUsageMeters', $contents);
        $this->assertStringContainsString('useKinetixBilling', $contents);
        // The page names itself: one <h1> screen readers jump to.
        $this->assertStringContainsString("<h1 class=\"text-2xl font-bold tracking-tight\">{{ t('kinetix.billing_page_title') }}</h1>", $contents);
        // A member without billing.manage sees the page but none of its writes.
        $this->assertStringContainsString('KinetixBillingAbilities', $contents);
        $this->assertStringContainsString('can: KinetixBillingAbilities;', $contents);
        $this->assertStringContainsString(':can-subscribe="canSubscribe"', $contents);
        $this->assertStringContainsString('props.can.manage && (!props.plansLocked || plan.slug === props.subscription?.trialPlan)', $contents);
        $this->assertStringContainsString(':trial-plan-slug="subscription?.trialPlan ?? null"', $contents);
        $this->assertStringContainsString("t('kinetix.billing_manage_forbidden')", $contents);
        $this->assertSame(2, substr_count($contents, ':can-manage="can.manage"'));

        File::deleteDirectory(resource_path('js/pages/Billing'));
    }

    public function test_it_scaffolds_the_seeder_when_requested(): void
    {
        $this->artisan('kinetix:make-billing', ['--seeder' => true])->assertSuccessful();

        $seederPath = database_path('seeders/PlanSeeder.php');

        $this->assertFileExists($seederPath);
        $this->assertStringContainsString('Plan::updateOrCreate', File::get($seederPath));

        File::delete($seederPath);
        File::deleteDirectory(resource_path('js/pages/Billing'));
    }
}
