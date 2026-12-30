
    <div class="container">
        <div class="row">
{{--            <h1>Book Room: {{ ($room->title) }}</h1>--}}

            <form method="POST" action="{{ route('front.bookings.store', $room->id) }}">
                @csrf
                <input type="hidden" id="room_id" name="room_id" value="{{ $room->id }}" required><br>
                <label for="check_in_date">{{ __('front.check_in_date') }}</label>
                <input type="date" id="check_in_date" name="check_in_date" required><br>

                <label for="check_in_time">{{ __('front.check_in_time') }}</label>
                <input type="time" id="check_in_time" name="check_in_time" required><br>

                <label for="check_in_date">{{ __('front.check_out_date') }}</label>
                <input type="date" id="check_out_date" name="check_out_date" required><br>

                <label for="check_in_time">{{ __('front.check_out_time') }}</label>
                <input type="time" id="check_out_time" name="check_out_time" required><br>

                <button type="submit">{{ __('front.book') }}</button>
            </form>
        </div>
    </div>
