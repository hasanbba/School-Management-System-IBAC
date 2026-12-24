<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Gallery;
use App\Models\Notice;
use App\Models\SchoolSetting;
use App\Models\Slider;
use App\Models\Student;
use App\Models\Teacher;
use App\Support\ImageStorage;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    public function home()
    {
        return response()->json([
            'setting' => SchoolSetting::first(),
            'sliders' => Slider::where('is_active', true)->orderBy('sort_order')->get(),
            'notices' => Notice::currentlyVisible()->latest()->take(5)->get(),
            'gallery' => Gallery::latest()->take(12)->get(),
            'teachers' => Teacher::where('status', 'active')->take(8)->get(['id', 'name', 'designation']),
            'stats' => ['students' => Student::count(), 'teachers' => Teacher::count()],
        ]);
    }

    public function gallery()
    {
        return response()->json(Gallery::latest()->paginate(24));
    }

    public function notices()
    {
        return response()->json(Notice::currentlyVisible()->latest()->paginate(20));
    }

    public function storeEnquiry(Request $request)
    {
        $v = $request->validate([
            'student_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'guardian_name' => 'nullable|string|max:255',
            'class' => 'nullable|string|max:100',
            'message' => 'nullable|string|max:2000',
        ]);

        return response()->json(AdmissionEnquiry::create($v), 201);
    }

    // Admin CMS
    public function settings()
    {
        return response()->json(SchoolSetting::first());
    }

    public function updateSetting(Request $request)
    {
        $s = SchoolSetting::current();
        $data = $request->all();
        if ($request->hasFile('logo')) {
            $request->validate(['logo' => 'image|mimes:jpg,jpeg,png,webp|max:5120']);
            $data['logo'] = ImageStorage::storeAsWebp($request->file('logo'), 'website');
        }
        unset($data['logo_file']);
        $s->update($data);

        return response()->json($s);
    }

    public function sliders()
    {
        return response()->json(Slider::orderBy('sort_order')->get());
    }

    public function storeSlider(Request $request)
    {
        $data = $request->all();
        if ($request->hasFile('image')) {
            $request->validate(['image' => 'image|mimes:jpg,jpeg,png,webp|max:5120']);
            $data['image'] = ImageStorage::storeAsWebp($request->file('image'), 'website');
        }

        return response()->json(Slider::create($data), 201);
    }

    public function deleteSlider($id)
    {
        Slider::findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }

    public function galleries()
    {
        return response()->json(Gallery::latest()->get());
    }

    public function storeGallery(Request $request)
    {
        $data = $request->all();
        if ($request->hasFile('image')) {
            $request->validate(['image' => 'image|mimes:jpg,jpeg,png,webp|max:5120']);
            $data['image'] = ImageStorage::storeAsWebp($request->file('image'), 'website');
        }

        return response()->json(Gallery::create($data), 201);
    }

    public function deleteGallery($id)
    {
        Gallery::findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }

    public function enquiries(Request $request)
    {
        $query = AdmissionEnquiry::query()->latest();
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($builder) use ($search): void {
                $builder->where('student_name', 'like', "%{$search}%")
                    ->orWhere('guardian_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('class', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status') && in_array($request->query('status'), ['new', 'contacted', 'admitted', 'closed'], true)) {
            $query->where('status', $request->query('status'));
        }

        $page = $query->paginate(20);

        return response()->json(array_merge($page->toArray(), [
            'new_enquiries_count' => AdmissionEnquiry::query()->where('status', 'new')->count(),
        ]));
    }

    public function updateEnquiry(Request $request, $id)
    {
        $data = $request->validate(['status' => ['required', 'string', 'in:new,contacted,admitted,closed']]);
        $enquiry = AdmissionEnquiry::findOrFail($id);
        $enquiry->update($data);

        return response()->json($enquiry);
    }
}
