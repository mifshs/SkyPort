<?php

use App\Models\Booking;
use App\Models\Status;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('login', 'administrator')->firstOrFail();
    $this->user = User::factory()->create(['login' => 'ivan']);
});

function makeBooking(User $user, array $attributes = []): Booking
{
    return $user->bookings()->create([
        'service' => Booking::SERVICES[0],
        'flight' => 'SU 1234',
        'departure_at' => now()->addDays(2),
        'passengers' => 2,
        'wishes' => 'Место у окна',
        'payment' => Booking::PAYMENTS[0],
        'status_id' => Status::where('title', Status::NEW)->value('id'),
        ...$attributes,
    ]);
}

function statusId(string $title): int
{
    return Status::where('title', $title)->value('id');
}

test('статусы соответствуют ТЗ', function () {
    expect(Status::orderBy('id')->pluck('title')->all())
        ->toBe(['новая', 'подтверждена', 'услуга оказана', 'отменена']);
});

test('главная ведёт на вход, страницы входа и регистрации открываются', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertOk()->assertSee('Вход в SkyPort');
    $this->get('/register')->assertOk()->assertSee('Регистрация в SkyPort');
});

test('регистрация: роль не подменить, пассажир попадает в «Мои заявки»', function () {
    $response = $this->post(route('register.store'), [
        'lastname' => 'Петров',
        'firstname' => 'Пётр',
        'middlename' => 'Петрович',
        'tel' => '+7 900 111-22-33',
        'email' => 'petrov@example.com',
        'login' => 'petrov_1',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => 'admin',
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
    $created = User::where('login', 'petrov_1')->firstOrFail();

    expect($created->role)->toBe('user')
        ->and($created->fullName())->toBe('Петров Пётр Петрович');

    $this->get('/dashboard')->assertRedirect(route('bookings.index'));
});

test('регистрация: повторные логин и email отклоняются', function () {
    $response = $this->post(route('register.store'), [
        'lastname' => 'Иванов',
        'firstname' => 'Иван',
        'middlename' => '',
        'tel' => '+7 900 222-33-44',
        'email' => $this->user->email,
        'login' => $this->user->login,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertSessionHasErrors(['email', 'login']);
    $this->assertGuest();
});

test('вход: неверный пароль — сообщение на русском; administrator попадает в панель диспетчера', function () {
    $this->post(route('login.store'), [
        'login' => 'administrator',
        'password' => 'wrong',
    ])->assertSessionHasErrors(['login' => 'Неверный логин или пароль.']);

    $this->assertGuest();

    $this->post(route('login.store'), [
        'login' => 'administrator',
        'password' => 'administrator',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($this->admin);
    $this->get('/dashboard')->assertRedirect(route('admin.bookings'));
});

test('разграничение доступа', function () {
    $this->get('/bookings')->assertRedirect('/login');
    $this->get('/admin/bookings')->assertRedirect('/login');
    $this->actingAs($this->user)->get('/admin/bookings')->assertForbidden();
    $this->actingAs($this->admin)->get('/bookings')->assertForbidden();
    $this->actingAs($this->admin)->get('/bookings/create')->assertForbidden();
});

test('создание заявки: проверка данных, номер рейса приводится к единому виду', function () {
    Livewire::actingAs($this->user)->test('pages::bookings.create')
        ->set('service', 'неизвестно')
        ->set('flight', 'РЕЙС5')
        ->set('departure_at', '2020-01-01T10:00')
        ->set('passengers', 12)
        ->set('payment', '')
        ->call('save')
        ->assertHasErrors(['service', 'flight', 'departure_at', 'passengers', 'payment']);

    $departure = now()->addDays(3)->format('Y-m-d\TH:i');

    Livewire::actingAs($this->user)->test('pages::bookings.create')
        ->set('service', Booking::SERVICES[0])
        ->set('flight', 'su1234')
        ->set('departure_at', $departure)
        ->set('passengers', 2)
        ->set('wishes', '   ')
        ->set('payment', Booking::PAYMENTS[0])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('bookings.index'));

    $booking = Booking::firstOrFail();

    expect($booking->flight)->toBe('SU 1234')
        ->and($booking->wishes)->toBeNull()
        ->and($booking->status->title)->toBe('новая')
        ->and($booking->departure_at->isFuture())->toBeTrue();
});

test('пассажир видит только свои заявки', function () {
    $mine = makeBooking($this->user, ['flight' => 'SU 1111']);
    $other = makeBooking(User::factory()->create(), ['flight' => 'S7 2222']);

    Livewire::actingAs($this->user)->test('pages::bookings.index')
        ->assertSee($mine->flight)
        ->assertDontSee($other->flight);
});

test('пассажир отменяет свою новую заявку', function () {
    $booking = makeBooking($this->user);

    Livewire::actingAs($this->user)->test('pages::bookings.index')
        ->assertSee('Отменить заявку')
        ->call('cancel', $booking->id)
        ->assertDontSee('Отменить заявку');

    expect($booking->fresh()->status->title)->toBe('отменена');
});

test('нельзя отменить чужую или уже подтверждённую заявку', function () {
    $foreign = makeBooking(User::factory()->create());
    Livewire::actingAs($this->user)->test('pages::bookings.index')
        ->call('cancel', $foreign->id)
        ->assertNotFound();
    expect($foreign->fresh()->status->title)->toBe('новая');

    $confirmed = makeBooking($this->user, ['status_id' => statusId('подтверждена')]);
    Livewire::actingAs($this->user)->test('pages::bookings.index')
        ->assertDontSee('Отменить заявку')
        ->call('cancel', $confirmed->id)
        ->assertForbidden();
    expect($confirmed->fresh()->status->title)->toBe('подтверждена');
});

test('администратор видит данные пассажира и меняет статус', function () {
    $booking = makeBooking($this->user);
    $doneId = statusId('услуга оказана');

    Livewire::actingAs($this->admin)->test('pages::admin.bookings')
        ->assertSee($this->user->fullName())
        ->assertSee($this->user->tel)
        ->assertSee($this->user->email)
        ->call('updateStatus', $booking->id, $doneId);

    expect($booking->fresh()->status->title)->toBe('услуга оказана');
});

test('администратор фильтрует заявки по статусу', function () {
    $newBooking = makeBooking($this->user, ['flight' => 'SU 1001']);
    $confirmedBooking = makeBooking($this->user, [
        'flight' => 'S7 2002',
        'status_id' => statusId('подтверждена'),
    ]);

    Livewire::actingAs($this->admin)->test('pages::admin.bookings')
        ->assertSee($newBooking->flight)
        ->assertSee($confirmedBooking->flight)
        ->set('filter', (string) statusId('новая'))
        ->assertSee($newBooking->flight)
        ->assertDontSee($confirmedBooking->flight);
});

test('пассажир не может вызвать updateStatus', function () {
    $booking = makeBooking($this->user);

    Livewire::actingAs($this->user)->test('pages::admin.bookings')
        ->call('updateStatus', $booking->id, statusId('подтверждена'))
        ->assertForbidden();

    expect($booking->fresh()->status->title)->toBe('новая');
});

test('профиль открывается и сохраняет ФИО', function () {
    $this->actingAs($this->user)->get(route('profile.edit'))->assertOk();

    Livewire::actingAs($this->user)->test('pages::settings.profile')
        ->set('lastname', 'Сидоров')
        ->set('firstname', 'Алексей')
        ->set('middlename', 'Игоревич')
        ->set('tel', '+7 999 000-11-22')
        ->set('email', 'sidorov@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($this->user->fresh()->fullName())->toBe('Сидоров Алексей Игоревич')
        ->and($this->user->fresh()->tel)->toBe('+7 999 000-11-22');
});
