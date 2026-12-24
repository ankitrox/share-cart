<?php
/**
 * Admin prompts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Admin\Capability;
use Ankit\WCSSC\Admin\Feedback\ReviewPrompt;
use Ankit\WCSSC\Admin\Prompts\DismissLink;
use Ankit\WCSSC\Admin\Prompts\NoticePlacement;
use Ankit\WCSSC\Admin\Prompts\PromptContextFactory;
use Ankit\WCSSC\Admin\Prompts\PromptView;
use Ankit\WCSSC\Admin\Prompts\SlotPlacement;
use Ankit\WCSSC\Admin\Promotions\UpsellPrompts;
use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Application\Prompts\CampaignUrl;
use Ankit\WCSSC\Application\Prompts\Dismissals;
use Ankit\WCSSC\Application\Prompts\PromotionsGate;
use Ankit\WCSSC\Application\Prompts\PromptActions;
use Ankit\WCSSC\Application\Prompts\PromptRegistry;
use Ankit\WCSSC\Application\Prompts\PromptSelector;
use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\Clock;
use Ankit\WCSSC\Contracts\DismissalStore;
use Ankit\WCSSC\Contracts\DismissPolicies;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Http\PromptsController;
use Ankit\WCSSC\Infrastructure\UserMetaDismissalStore;

defined( 'ABSPATH' ) || exit;

/**
 * Notices and teasers shown in the admin, and what users closed.
 */
final class PromptsServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set( DismissalStore::class, static fn() => new UserMetaDismissalStore() );
		$c->set( Dismissals::class, static fn( Container $c ) => new Dismissals( $c->get( DismissalStore::class ), $c->get( Clock::class ) ) );
		$c->set( PromptRegistry::class, static fn() => new PromptRegistry() );
		$c->set( DismissPolicies::class, static fn( Container $c ) => $c->get( PromptRegistry::class ) );
		$c->set( PromotionsGate::class, static fn() => new PromotionsGate( array( Capability::class, 'manage' ) ) );
		$c->set(
			PromptSelector::class,
			static fn( Container $c ) => new PromptSelector(
				$c->get( PromptRegistry::class ),
				$c->get( Dismissals::class ),
				$c->get( PromotionsGate::class )
			)
		);
		$c->set( CampaignUrl::class, static fn() => new CampaignUrl() );
		$c->set( PromptContextFactory::class, static fn( Container $c ) => new PromptContextFactory( $c->get( StatsService::class ), $c->get( Clock::class ), $c->get( SeenTracker::class ) ) );
		$c->set( PromptActions::class, static fn( Container $c ) => new PromptActions( $c->get( Dismissals::class ), $c->get( DismissPolicies::class ) ) );
		$c->set( PromptsController::class, static fn( Container $c ) => new PromptsController( $c->get( PromptActions::class ) ) );
		$c->set( DismissLink::class, static fn( Container $c ) => new DismissLink( $c->get( PromptActions::class ) ) );
		$c->set( PromptView::class, static fn() => new PromptView() );
		$c->set(
			NoticePlacement::class,
			static fn( Container $c ) => new NoticePlacement(
				$c->get( PromptSelector::class ),
				$c->get( PromptContextFactory::class ),
				$c->get( PromptView::class )
			)
		);
		$c->set(
			UpsellPrompts::class,
			static fn( Container $c ) => new UpsellPrompts(
				$c->get( CampaignUrl::class ),
				$c->get( PromotionsGate::class ),
				$c->get( PromptContextFactory::class ),
				$c->get( PromptView::class )
			)
		);
		$c->set( ReviewPrompt::class, static fn() => new ReviewPrompt() );
		$c->set(
			SlotPlacement::class,
			static fn( Container $c ) => new SlotPlacement(
				$c->get( PromptSelector::class ),
				$c->get( PromptContextFactory::class ),
				$c->get( PromptView::class )
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( PromptsController::class )->register();
		$c->get( DismissLink::class )->register();
		$c->get( NoticePlacement::class )->register();
		$c->get( SlotPlacement::class )->register();
		$c->get( UpsellPrompts::class )->register();
		$c->get( ReviewPrompt::class )->register();
	}
}
