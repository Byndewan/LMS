<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\SubCategory;
use App\Support\Slug;
use Intervention\Image\ImageManager;
use Intervention\Image\Laravel\Facades\Image;

class CategoryController extends Controller
{
    public function AllCategory()
    {
        $category = Category::latest()->get();
        return view('admin.backend.category.all_category', compact('category'));
    }

    public function AddCategory()
    {
        return view('admin.backend.category.add_category');
    }

    public function StoreCategory(Request $request)
    {
        $request->validate(['category_name' => 'required|string|max:255', 'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $image = $request->file('image');
        $name_gen = hexdec(uniqid()). '.'. $image->extension();
        Image::read($image)->resize(370,246)->save('upload/category/'. $name_gen);
        $save_url = 'upload/category/'. $name_gen;

        Category::insert([
            'category_name' => $request->category_name,
            'category_slug' => \App\Support\Slug::unique('categories', 'category_slug', $request->category_name),
            'image' => $save_url,
        ]);

        $notification = array(
            'message' => 'Category Inserted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('all.category')->with($notification);
    }

    public function EditCategory($id)
    {
        $category = Category::findOrFail($id);
        return view('admin.backend.category.edit_category', compact('category'));
    }

    public function UpdateCategory(Request $request)
    {
        $request->validate(['category_name' => 'required|string|max:255', 'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $cat_id = $request->id;

        if ($request->file('image')) {

            $image = $request->file('image');
            $name_gen = hexdec(uniqid()). '.'. $image->extension();
            Image::read($image)->resize(370,246)->save('upload/category/'. $name_gen);
            $save_url = 'upload/category/'. $name_gen;

            Category::findOrFail($cat_id)->update([
                'category_name' => $request->category_name,
                'category_slug' => \App\Support\Slug::unique('categories', 'category_slug', $request->category_name, $cat_id),
                'image' => $save_url,
            ]);

            $notification = array(
                'message' => 'Category Updated Successfully!',
                'alert-type' => 'success'
            );

            return redirect()->route('all.category')->with($notification);
        } else {
            Category::findOrFail($cat_id)->update([
                'category_name' => $request->category_name,
                'category_slug' => \App\Support\Slug::unique('categories', 'category_slug', $request->category_name, $cat_id),
            ]);

            $notification = array(
                'message' => 'Category Updated Successfully!',
                'alert-type' => 'success'
            );

            return redirect()->route('all.category')->with($notification);
        }
    }

    public function DeleteCategory($id)
    {
        $item = Category::findOrFail($id);

        // Courses would point at a missing category and their pages would break.
        if (\App\Models\Course::where('category_id', $item->id)->exists()) {
            return redirect()->back()->with([
                'message' => 'This category still has courses. Move or delete them first.',
                'alert-type' => 'error',
            ]);
        }
        // The single-mode site is locked to this category (the FK also refuses).
        if ((int) \App\Models\SiteSetting::where('single_category_id', $item->id)->count() > 0) {
            return redirect()->back()->with([
                'message' => 'This category is used by the single-category mode (Site Setting). Change the mode first.',
                'alert-type' => 'error',
            ]);
        }
        \App\Models\SubCategory::where('category_id', $item->id)->delete();

        // Safe delete: only inside public/upload, and a missing file is not an error.
        \App\Support\Uploads::delete($item->image);

        $item->delete();

        $notification = array(
            'message' => 'Category Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    //////// ALL SUB CATEGORY ////////
    public function AllSubCategory()
    {
        $subcategory = SubCategory::latest()->get();
        return view('admin.backend.subcategory.all_subcategory', compact('subcategory'));
    }

    public function AddSubCategory()
    {
        $category = Category::latest()->get();
        return view('admin.backend.subcategory.add_subcategory', compact('category'));

    }

    public function StoreSubCategory(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'subcategory_name' => ['required', 'string', 'max:255'],
        ]);

        SubCategory::create([
            'category_id' => $data['category_id'],
            'subcategory_name' => $data['subcategory_name'],
            'subcategory_slug' => Slug::unique('sub_categories', 'subcategory_slug', $data['subcategory_name']),
        ]);

        $notification = array(
            'message' => 'SubCategory Inserted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('all.subcategory')->with($notification);
    }

    public function EditSubCategory($id)
    {
        $category = Category::latest()->get();
        $subcategory = SubCategory::findOrFail($id);

        return view('admin.backend.subcategory.edit_subcategory', compact('subcategory', 'category'));
    }

    public function UpdateSubCategory(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:sub_categories,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'subcategory_name' => ['required', 'string', 'max:255'],
        ]);

        SubCategory::findOrFail($data['id'])->update([
            'category_id' => $data['category_id'],
            'subcategory_name' => $data['subcategory_name'],
            'subcategory_slug' => Slug::unique('sub_categories', 'subcategory_slug', $data['subcategory_name'], $data['id']),
        ]);

        $notification = array(
            'message' => 'SubCategory Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('all.subcategory')->with($notification);
    }

    public function DeleteSubCategory($id)
    {
        // Courses are linked to a category only (there is no courses.subcategory_id).
        SubCategory::findOrFail($id)->delete();

        $notification = array(
            'message' => 'SubCategory Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }
}
