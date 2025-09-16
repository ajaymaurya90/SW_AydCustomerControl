<?php declare(strict_types=1);

/**
 * If customer approval is pending, then his login attempt must be stoped and show him appropriate message.
 */

namespace AydCustomerControl\Subscriber;

use Shopware\Core\Checkout\Customer\Event\CustomerLoginEvent;
use Shopware\Core\Framework\Routing\Exception\CustomerAuthenticationException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

class CustomerLoginSubscriber implements EventSubscriberInterface
{
    private EntityRepository $customerRepository;
    private RouterInterface $router;
    private RequestStack $requestStack;
    private TranslatorInterface $translator;
    private UrlGeneratorInterface $urlGenerator;

    public function __construct(
        EntityRepository $customerRepository,
        RouterInterface $router,
        RequestStack $requestStack,
        TranslatorInterface $translator
    )
    {
        $this->customerRepository = $customerRepository;
        $this->router = $router;
        $this->requestStack = $requestStack;
        $this->translator = $translator;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CustomerLoginEvent::class => 'onCustomerLogin'
        ];
    }

    public function onCustomerLogin(CustomerLoginEvent $event): void
    {
        $customer = $event->getCustomer();
        $customFields = $customer->getCustomFields();

        if (isset($customFields['approval_status'])) {
            $approvalStatus = $customFields['approval_status'];
            if($approvalStatus === 'pending' or $approvalStatus === 'rejected') {
                $session = $this->requestStack->getSession();
                $session->invalidate();
                $message = $this->translator->trans('aydCustomer.registration.pending');
                $session->getFlashBag()->add('danger', $message);

                $url = $this->urlGenerator->generate('frontend.account.login.page');
                $response = new RedirectResponse($url);
                $response->send();
                exit;

            }
        }

        // If approved → do nothing (login continues normally)

    }
}

