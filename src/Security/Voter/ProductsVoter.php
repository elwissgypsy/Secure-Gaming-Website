<?php

namespace App\Security\Voter;

use App\Entity\Products;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class ProductsVoter extends Voter
{
    const EDIT = 'PRODUCT_EDIT';
    const DELETE = 'PRODUCT_DELETE';

    private AuthorizationCheckerInterface $authorizationChecker;

    // Inject the AuthorizationCheckerInterface service into the constructor
    public function __construct(AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->authorizationChecker = $authorizationChecker;
    }

    protected function supports(string $attribute, $product): bool
    {
        if (!in_array($attribute, [self::EDIT, self::DELETE])) {
            return false;
        }

        if (!$product instanceof Products) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute(string $attribute, $product, TokenInterface $token): bool
    {
        // Get the current user
        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            return false;
        }

        // Check if the user has the admin role
        if ($this->authorizationChecker->isGranted('ROLE_ADMIN')) {
            return true;
        }

        // Check the permissions for edit or delete
        switch ($attribute) {
            case self::EDIT:
                return $this->canEdit();
            case self::DELETE:
                return $this->canDelete();
        }

        return false;
    }

    private function canEdit(): bool
    {
        return $this->authorizationChecker->isGranted('ROLE_PRODUCT_ADMIN');
    }

    private function canDelete(): bool
    {
        return $this->authorizationChecker->isGranted('ROLE_ADMIN');
    }
}
