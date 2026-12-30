@extends('layouts.app') <!-- Assuming you have a layout setup -->

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">{{ __('room_labels.search_accommodation') }}</div>
                    <div class="card-body">
                        <form action="{{ route('front.rooms') }}" method="GET" class="form-inline">
                            <label for="accommodation">{{ __('front.accommodation_label') }}</label>
                            <select name="accommodation" id="accommodation" class="form-control mx-sm-3">
                                <option value="">{{ __('room_labels.select_accommodation') }}</option>
                                <!-- Add your accommodation fields here -->
                                @foreach($accommodations as $accommodation)
                                    <option value="{{$accommodation->id}}">{{$accommodation->title}}</option>
                                @endforeach
                            </select>

                            <label for="room_type">{{ __('front.room_type_label') }}</label>
                            <select name="room_type" id="room_type" class="form-control mx-sm-3">
                                <option value="">{{ __('room_labels.select_room_type') }}</option>
                                <!-- Add your room type fields here -->
                                @foreach($roomTypes as $roomType)
                                    <option value="{{$roomType->id}}">{{$roomType->title}}</option>
                                @endforeach
                            </select>

                            <button type="submit" class="btn btn-primary">{{ __('room_labels.search') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            @foreach ($rooms as $room)
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">{{ $room->title }}</h5>
                            <p class="card-text">{{ $room->description }}</p>
                            <a href="{{ route('front.room.show', $room) }}" class="btn btn-primary">{{ __('room_labels.view_details') }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
