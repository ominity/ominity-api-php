<?php

namespace Ominity\Api\Endpoints\Users;

use Ominity\Api\Endpoints\EndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\ResourceFactory;
use Ominity\Api\Resources\Users\User;

/**
 * Verify a user's phone number with a texted code. Set the number itself with
 * `$client->users->update($userId, ['phone' => '+32470123456'])` (international format; null removes it).
 */
class UserPhoneEndpoint extends EndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "users/{userId}/phone";

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new User($this->client);
    }

    /**
     * Text a 6-digit verification code to the user's phone number. Valid for 10 minutes.
     *
     * @param User $user
     * @param array $data Optional `ipAddress` of the visitor, for rate limiting.
     * @return \stdClass With `expiresAt` (ISO-8601).
     * @throws ApiException 422 when there is no number, it is verified, texts are unavailable or a code was sent
     *                      too recently.
     */
    public function sendVerificationFor(User $user, array $data = [])
    {
        return $this->sendVerificationForId($user->id, $data);
    }

    /**
     * @param int $userId
     * @param array $data
     * @return \stdClass
     * @throws ApiException
     */
    public function sendVerificationForId($userId, array $data = [])
    {
        if (empty($userId)) {
            throw new ApiException("Invalid user ID.");
        }

        $this->setPathVariables(['userId' => $userId]);

        return $this->client->performHttpCall(
            self::REST_CREATE,
            $this->getResourcePath() . '/verification',
            $this->parseRequestBody($data)
        );
    }

    /**
     * Confirm the texted code; the number is then verified (`phoneVerifiedAt`).
     *
     * @param User $user
     * @param string $code
     * @return User
     * @throws ApiException 422 when the code is wrong or expired.
     */
    public function verifyFor(User $user, string $code)
    {
        return $this->verifyForId($user->id, $code);
    }

    /**
     * @param int $userId
     * @param string $code
     * @return User
     * @throws ApiException
     */
    public function verifyForId($userId, string $code)
    {
        if (empty($userId)) {
            throw new ApiException("Invalid user ID.");
        }

        $this->setPathVariables(['userId' => $userId]);

        $result = $this->client->performHttpCall(
            self::REST_CREATE,
            $this->getResourcePath() . '/verify',
            $this->parseRequestBody(['code' => $code])
        );

        return ResourceFactory::createFromApiResult($result, new User($this->client));
    }
}
