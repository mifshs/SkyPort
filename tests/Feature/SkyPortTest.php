<?php

use App\Models\Booking;
use App\Models\Flight;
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
    $service = $attributes['service'] ?? Booking::SERVICES[0];
    $passengers = $attributes['passengers'] ?? 2;

    return $user->bookings()->create([
        'service' => $service,
        'flight' => 'SU 1234',
        'departure_at' => now()->addDays(2),
        'passengers' => $passengers,
        'total_price' => Booking::calculateTotal($service, $passengers),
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

test('статусы и рейсы соответствуют ТЗ', function () {
    expect(Status::orderBy('id')->pluck('title')->all())
        ->toBe(['новая', 'подтверждена', 'услуга оказана', 'отменена'])
        ->and(Flight::count())->toBeGreaterThanOrEqual(5);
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

test('разграничение доступа и своя страница 403', function () {
    $this->get('/bookings')->assertRedirect('/login');
    $this->get('/admin/bookings')->assertRedirect('/login');
    $this->actingAs($this->user)->get('/admin/bookings')
        ->assertForbidden()
        ->assertSee('403')
        ->assertSee('Доступ запрещён')
        ->assertSee('На главную');
    $this->actingAs($this->admin)->get('/bookings')
        ->assertForbidden()
        ->assertSee('На главную');
    $this->actingAs($this->admin)->get('/bookings/create')
        ->assertForbidden()
        ->assertSee('На главную');
});

test('создание заявки: выбор рейса из БД, автоподстановка вылета и расчёт стоимости на сервере', function () {
    $pastFlight = Flight::create([
        'number' => 'XX 999',
        'destination' => 'Прошлый рейс',
        'departure_at' => now()->subHour(),
    ]);

    Livewire::actingAs($this->user)->test('pages::bookings.create')
        ->set('service', 'неизвестно')
        ->set('flightId', 999999)
        ->set('passengers', 12)
        ->set('payment', '')
        ->call('save')
        ->assertHasErrors(['service', 'flightId', 'passengers', 'payment']);

    Livewire::actingAs($this->user)->test('pages::bookings.create')
        ->set('service', Booking::SERVICES[0])
        ->set('flightId', $pastFlight->id)
        ->set('passengers', 1)
        ->set('payment', Booking::PAYMENTS[0])
        ->call('save')
        ->assertHasErrors(['flightId']);

    $flight = Flight::where('departure_at', '>', now())->firstOrFail();

    Livewire::actingAs($this->user)->test('pages::bookings.create')
        ->set('service', 'Бизнес-зал')
        ->set('flightId', $flight->id)
        ->assertSet('departure_at', $flight->departure_at->format('Y-m-d\TH:i'))
        ->set('passengers', 2)
        ->set('wishes', '   ')
        ->set('payment', Booking::PAYMENTS[0])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('bookings.index'));

    $booking = Booking::firstOrFail();

    expect($booking->flight)->toBe($flight->number)
        ->and($booking->departure_at->format('Y-m-d H:i'))->toBe($flight->departure_at->format('Y-m-d H:i'))
        ->and($booking->total_price)->toBe(Booking::SERVICE_PRICES['Бизнес-зал'] * 2)
        ->and($booking->wishes)->toBeNull()
        ->and($booking->status->title)->toBe('новая');
});

test('пассажир видит только свои заявки и их стоимость', function () {
    $mine = makeBooking($this->user, ['flight' => 'SU 1111', 'service' => 'Бизнес-зал', 'passengers' => 2]);
    $other = makeBooking(User::factory()->create(), ['flight' => 'S7 2222']);

    Livewire::actingAs($this->user)->test('pages::bookings.index')
        ->assertSee($mine->flight)
        ->assertSee('7 000 ₽')
        ->assertDontSee($other->flight);
});

test('пассажир отменяет свою новую заявку', function () {
    $booking = makeBooking($this->user, ['departure_at' => now()->addHours(3)]);

    Livewire::actingAs($this->user)->test('pages::bookings.index')
        ->assertSee('Отменить заявку')
        ->call('cancel', $booking->id)
        ->assertDontSee('Отменить заявку');

    expect($booking->fresh()->status->title)->toBe('отменена');
});

test('нельзя отменить чужую, подтверждённую или заявку менее чем за 2 часа до вылета', function () {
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

    $soon = makeBooking($this->user, ['departure_at' => now()->addMinutes(90)]);
    Livewire::actingAs($this->user)->test('pages::bookings.index')
        ->assertDontSee('Отменить заявку')
        ->call('cancel', $soon->id)
        ->assertForbidden();
    expect($soon->fresh()->status->title)->toBe('новая');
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

test('администратор фильтрует заявки по статусу и ищет по номеру рейса', function () {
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
        ->assertDontSee($confirmedBooking->flight)
        ->set('filter', '')
        ->set('search', 's72002')
        ->assertSee($confirmedBooking->flight)
        ->assertDontSee($newBooking->flight);
});

test('панель администратора выводит по 10 заявок на страницу и фильтр сбрасывает страницу', function () {
    for ($i = 1; $i <= 12; $i++) {
        makeBooking($this->user, [
            'flight' => sprintf('SU %04d', 1000 + $i),
            'departure_at' => now()->addDays(2)->addMinutes($i),
            'status_id' => $i === 1 ? statusId('подтверждена') : statusId('новая'),
        ]);
    }

    Livewire::actingAs($this->admin)->test('pages::admin.bookings')
        ->assertSee('SU 1001')
        ->assertSee('SU 1010')
        ->assertDontSee('SU 1011')
        ->call('nextPage')
        ->assertSee('SU 1011')
        ->assertSee('SU 1012')
        ->assertDontSee('SU 1001')
        ->set('filter', (string) statusId('подтверждена'))
        ->assertSee('SU 1001')
        ->assertDontSee('SU 1011');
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
