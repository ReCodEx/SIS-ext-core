<?php

$container = require_once __DIR__ . "/../bootstrap.php";

use App\Helpers\RecodexApiHelper;
use App\Helpers\SisHelper;
use App\Helpers\NamingHelper;
use App\Presenters\UsersPresenter;
use App\Exceptions\BadRequestException;
use App\Model\Entity\SisUser;
use App\Model\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GuzzleHttp\Client;
use Tester\Assert;

/**
 * @testCase
 */
class TestUsersPresenter extends Tester\TestCase
{
    /** @var UsersPresenter */
    protected $presenter;

    /** @var EntityManagerInterface */
    protected $em;

    /** @var  Nette\DI\Container */
    protected $container;

    /** @var Nette\Security\User */
    private $user;

    private $client;

    public function __construct()
    {
        global $container;
        $this->container = $container;
        $this->em = PresenterTestHelper::getEntityManager($container);
        $this->user = $container->getByType(\Nette\Security\User::class);
        $this->client = Mockery::mock(Client::class);

        $recodexHelperName = current($this->container->findByType(RecodexApiHelper::class));
        $namingHelper = $this->container->getByType(NamingHelper::class);
        $this->container->removeService($recodexHelperName);
        $this->container->addService($recodexHelperName, new RecodexApiHelper(
            [
                'extensionId' => 'sis-cuni',
                'apiBase' => 'https://recodex.example/',
            ],
            $namingHelper,
            $this->client
        ));

        $sisHelperName = current($this->container->findByType(SisHelper::class));
        $this->container->removeService($sisHelperName);
        $this->container->addService($sisHelperName, Mockery::mock(SisHelper::class));
    }

    protected function setUp()
    {
        PresenterTestHelper::fillDatabase($this->container);
        $this->presenter = PresenterTestHelper::createPresenter(
            $this->container,
            UsersPresenter::class
        );
    }

    protected function tearDown()
    {
        Mockery::close();

        if ($this->user->isLoggedIn()) {
            $this->user->logout(true);
        }
    }

    /**
     * Create (and persist) a SIS user entity associated with given (ReCodEx) user.
     */
    private function createSisUser(User $user, array $emails): SisUser
    {
        $sisUser = new SisUser(
            $user->getSisId(),
            $user->getSisId() . '-login',
            $emails,
            $user->getFirstName(),
            $user->getLastName()
        );
        $this->presenter->sisUsers->persist($sisUser);
        return $sisUser;
    }

    public function testSelectEmail()
    {
        PresenterTestHelper::login($this->container, PresenterTestHelper::STUDENT1_LOGIN);
        $user = PresenterTestHelper::getUser($this->container, PresenterTestHelper::STUDENT1_LOGIN);
        $this->createSisUser($user, [PresenterTestHelper::STUDENT1_LOGIN, 'student1-alt@example.com']);

        $payload = PresenterTestHelper::performPresenterRequest(
            $this->presenter,
            'Users',
            'POST',
            ['action' => 'selectEmail', 'id' => $user->getId()],
            ['email' => 'student1-alt@example.com']
        );

        Assert::count(2, $payload);
        Assert::type(User::class, $payload['user']);
        Assert::type(SisUser::class, $payload['sisUser']);
        Assert::equal($user->getId(), $payload['user']->getId());
        Assert::equal('student1-alt@example.com', $payload['sisUser']->getEmail());

        // make sure the change was persisted in the DB
        $this->em->clear();
        $reloadedUser = $this->presenter->sisUsers->get($user->getSisId());
        Assert::equal('student1-alt@example.com', $reloadedUser->getEmail());
    }

    public function testSelectEmailNotInAllEmailsFail()
    {
        PresenterTestHelper::login($this->container, PresenterTestHelper::STUDENT1_LOGIN);
        $user = PresenterTestHelper::getUser($this->container, PresenterTestHelper::STUDENT1_LOGIN);
        $this->createSisUser($user, [PresenterTestHelper::STUDENT1_LOGIN, 'student1-alt@example.com']);

        Assert::exception(
            function () use ($user) {
                PresenterTestHelper::performPresenterRequest(
                    $this->presenter,
                    'Users',
                    'POST',
                    ['action' => 'selectEmail', 'id' => $user->getId()],
                    ['email' => 'unknown@example.com']
                );
            },
            BadRequestException::class
        );

        // make sure the email was not changed
        $this->em->clear();
        $reloadedUser = $this->presenter->sisUsers->get($user->getSisId());
        Assert::equal(PresenterTestHelper::STUDENT1_LOGIN, $reloadedUser->getEmail());
    }
}

(new TestUsersPresenter())->run();
