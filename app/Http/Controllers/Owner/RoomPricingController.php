<?php
namespace App\Http\Controllers\Owner;
use App\Services\ChangeNotification;
use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomExtra;
use App\Models\RoomSeasonalPrice;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
/**
 * Εποχικές τιμές, έξτρα και πολιτική (ελάχιστες νύχτες/ακύρωση) ανά δωμάτιο.
 * Μόνο ο ιδιοκτήτης του καταλύματος (accommodation.user_id).
 */
class RoomPricingController extends Controller {
    public function __construct()
    {
        $this->middleware('role:Accommodation/Rooms Owner');
    }

    public function index(Room $room) {
        $this->authorizeRoom($room);
        $room->load(['seasonalPrices', 'extras.translations', 'accommodation']);
        return view('auth.rooms.pricing', compact('room'));
    }
    public function updatePolicy(Request $request, Room $room) {
        $this->authorizeRoom($room);
        $data = $request->validate([
            'min_nights' => 'required|integer|min:1|max:365',
            'cancellation_free_days' => 'required|integer|min:0|max:365',
            'cancellation_fee_percent' => 'required|numeric|min:0|max:100',
        ]);
        $beforeNotification = ChangeNotification::snapshot($room);
        $room->update($data);
        return back()->with(ChangeNotification::updated('room_pricing', $beforeNotification, $room, ['min_nights','cancellation_free_days','cancellation_fee_percent']));
    }
    public function storeSeasonal(Request $request, Room $room) {
        $this->authorizeRoom($room);
        $seasonal = new RoomSeasonalPrice($this->validateSeasonal($request) + ['room_id' => $room->id]);
        $this->assertNoOverlap($seasonal);
        $seasonal->save();
        return back()->with(ChangeNotification::created('seasonal_price', $seasonal, ['start_date','end_date','price','active']));
    }
    public function updateSeasonal(Request $request, Room $room, RoomSeasonalPrice $seasonal) {
        $this->authorizeRoom($room);
        abort_unless((int) $seasonal->room_id === (int) $room->id, 404);
        $beforeNotification = ChangeNotification::snapshot($seasonal);
        $seasonal->fill($this->validateSeasonal($request));
        $this->assertNoOverlap($seasonal);
        $seasonal->save();
        return back()->with(ChangeNotification::updated('seasonal_price', $beforeNotification, $seasonal));
    }
    public function destroySeasonal(Room $room, RoomSeasonalPrice $seasonal) {
        $this->authorizeRoom($room);
        abort_unless((int) $seasonal->room_id === (int) $room->id, 404);
        $beforeNotification = ChangeNotification::snapshot($seasonal);
        $seasonal->delete();
        return back()->with(ChangeNotification::deleted('seasonal_price', $seasonal, $beforeNotification));
    }
    public function storeExtra(Request $request, Room $room) {
        $this->authorizeRoom($room);
        $extra = new RoomExtra($this->validateExtra($request) + ['room_id' => $room->id]);
        $extra->save();
        $this->saveExtraTranslations($request, $extra);
        return back()->with(ChangeNotification::created('room_extra', $extra, ['price','charge_type','active']));
    }
    public function updateExtra(Request $request, Room $room, RoomExtra $extra) {
        $this->authorizeRoom($room);
        abort_unless((int) $extra->room_id === (int) $room->id, 404);
        $beforeNotification = ChangeNotification::snapshot($extra);
        $extra->update($this->validateExtra($request));
        $this->saveExtraTranslations($request, $extra);
        return back()->with(ChangeNotification::updated('room_extra', $beforeNotification, $extra));
    }
    public function destroyExtra(Room $room, RoomExtra $extra) {
        $this->authorizeRoom($room);
        abort_unless((int) $extra->room_id === (int) $room->id, 404);
        // Παλιές κρατήσεις κρατούν το snapshot τους (booking_extras.room_extra_id -> null).
        $beforeNotification = ChangeNotification::snapshot($extra);
        $extra->delete();
        return back()->with(ChangeNotification::deleted('room_extra', $extra, $beforeNotification));
    }
    private function authorizeRoom(Room $room): void {
        $this->authorizeOwnership($room->accommodation?->user_id);
    }
    private function validateSeasonal(Request $request): array {
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'price' => 'required|numeric|min:0|max:1000000',
            'active' => 'nullable|boolean',
        ]);
        $data['active'] = $request->has('active') ? $request->boolean('active') : true;
        return $data;
    }
    private function assertNoOverlap(RoomSeasonalPrice $seasonal): void {
        if ($seasonal->overlapsExisting()) {
            throw ValidationException::withMessages(['start_date' => __('panel.seasonal_overlap')]);
        }
    }
    private function validateExtra(Request $request): array {
        $data = $request->validate([
            'price' => 'required|numeric|min:0|max:1000000',
            'charge_type' => 'required|in:' . RoomExtra::PER_NIGHT . ',' . RoomExtra::PER_STAY,
            'active' => 'nullable|boolean',
            'el.title' => 'nullable|string|max:255',
            'en.title' => 'nullable|string|max:255',
            'el.description' => 'nullable|string|max:2000',
            'en.description' => 'nullable|string|max:2000',
        ]);
        if (!filled($data['el']['title'] ?? null) && !filled($data['en']['title'] ?? null)) {
            throw ValidationException::withMessages(['el.title' => __('panel.extra_title_el')]);
        }
        return ['price' => $data['price'], 'charge_type' => $data['charge_type'],
            'active' => $request->has('active') ? $request->boolean('active') : true];
    }
    private function saveExtraTranslations(Request $request, RoomExtra $extra): void {
        // Κενή γλώσσα παίρνει τον τίτλο της άλλης, ώστε το snapshot el+en να είναι πάντα γεμάτο.
        $titles = ['el' => $request->input('el.title'), 'en' => $request->input('en.title')];
        foreach (['el', 'en'] as $locale) {
            $other = $locale === 'el' ? 'en' : 'el';
            $extra->translateOrNew($locale)->title = filled($titles[$locale]) ? $titles[$locale] : $titles[$other];
            $extra->translateOrNew($locale)->description = $request->input($locale . '.description');
        }
        $extra->save();
    }
}
