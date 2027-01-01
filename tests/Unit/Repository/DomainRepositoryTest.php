<?php

declare(strict_types=1);

namespace Tests\Unit\Repository;

use Fyennyi\MofhApi\Contract\TransportInterface;
use Fyennyi\MofhApi\Dto\Domain\UserDomain;
use Fyennyi\MofhApi\Repository\DomainRepository;
use PHPUnit\Framework\TestCase;

class DomainRepositoryTest extends TestCase
{
    public function testCheckAvailabilityReturnsTrue() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->with('POST', 'checkavailable.php', ['api_user' => 'user', 'api_key' => 'key', 'domain' => 'example.com'], 'json')
            ->willReturn(['1']);

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->assertTrue($repo->checkAvailability('example.com'));
    }

    public function testCheckAvailabilityReturnsFalse() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->willReturn(['0']);

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->assertFalse($repo->checkAvailability('example.com'));
    }

    public function testCheckAvailabilityWithScalarResponse() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->willReturn('1');

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->assertTrue($repo->checkAvailability('example.com'));
    }

    public function testGetUserDomainsReturnsDocumentedJsonArray() : void
    {
        $transport = $this->createMock(TransportInterface::class);

        $transport->expects($this->once())
            ->method('request')
            ->with('POST', 'getuserdomains.php', ['api_user' => 'user', 'api_key' => 'key', 'username' => 'u1'], 'json')
            ->willReturn([['ACTIVE', 'd1.com'], ['ACTIVE', 'd2.com']]);

        $repo = new DomainRepository($transport, 'user', 'key');
        $domains = $repo->getUserDomains('u1');

        $this->assertCount(2, $domains);
        $this->assertInstanceOf(UserDomain::class, $domains[0]);
        $this->assertSame('d1.com', $domains[0]->domain);
        $this->assertSame('d2.com', $domains[1]->domain);
    }

    public function testGetUserDomainsThrowsExceptionOnNonArrayResponse() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('request')->willReturn('invalid');

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->expectException(\Fyennyi\MofhApi\Exception\MofhException::class);
        $repo->getUserDomains('u1');
    }

    public function testGetUserDomainsThrowsExceptionOnNullResponse() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('request')->willReturn(null);

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->expectException(\Fyennyi\MofhApi\Exception\MofhException::class);
        $this->expectExceptionMessage('MOFH returned an error for getuserdomains.php');
        $repo->getUserDomains('u1');
    }

    public function testGetUserDomainsThrowsExceptionOnInvalidDomainRecord() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('request')->willReturn([['ACTIVE']]);

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->expectException(\Fyennyi\MofhApi\Exception\MofhException::class);
        $this->expectExceptionMessage('Invalid domain record from getuserdomains.php');
        $repo->getUserDomains('u1');
    }

    public function testGetUserDomainsReturnsEmptyIfNoItems() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('request')->willReturn([]);

        $repo = new DomainRepository($transport, 'user', 'key');
        $domains = $repo->getUserDomains('u1');
        $this->assertCount(0, $domains);
    }

    public function testGetUserByDomainReturnsArray() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())
            ->method('request')
            ->with('POST', 'getdomainuser.php', ['api_user' => 'user', 'api_key' => 'key', 'domain' => 'd1.com'], 'json')
            ->willReturn(['user' => 'b12_123']);

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->assertSame(['user' => 'b12_123'], $repo->getUserByDomain('d1.com'));
    }

    public function testGetUserByDomainReturnsNullIfNotArray() : void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('request')->willReturn('not_an_array');

        $repo = new DomainRepository($transport, 'user', 'key');
        $this->assertNull($repo->getUserByDomain('d1.com'));
    }
}
