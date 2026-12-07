<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Comment;
use App\Models\Reply;
use Intervention\Image\Laravel\Facades\Image;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class BlogController extends Controller
{
    public function AllBlogCategory()
    {
        $category = BlogCategory::latest()->get();
        return view('admin.backend.blogcategory.blog_category',compact('category'));
    }

    public function StoreBlogCategory(Request $request)
    {
        $request->validate(['category_name' => ['required', 'string', 'max:255']]);

        BlogCategory::create([
            'category_name' => $request->category_name,
            'category_slug' => \App\Support\Slug::unique('blog_categories', 'category_slug', $request->category_name),
        ]);

        $notification = array(
            'message' => 'Blog Category Inserted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function EditBlogCategory($id)
    {
        $categories = BlogCategory::findOrFail($id);
        return response()->json($categories);
    }

    public function UpdateBlogCategory(Request $request)
    {
        $request->validate([
            'cat_id' => ['required', 'integer', 'exists:blog_categories,id'],
            'category_name' => ['required', 'string', 'max:255'],
        ]);
        $cat_id = (int) $request->cat_id;

        BlogCategory::findOrFail($cat_id)->update([
            'category_name' => $request->category_name,
            'category_slug' => \App\Support\Slug::unique('blog_categories', 'category_slug', $request->category_name, $cat_id),
        ]);

        $notification = array(
            'message' => 'Blog Category Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function DeleteBlogCategory($id)
    {
        $category = BlogCategory::findOrFail($id);

        if (BlogPost::where('blogcat_id', $category->id)->exists()) {
            return redirect()->back()->with([
                'message' => 'This blog category still has posts. Move or delete them first.',
                'alert-type' => 'error',
            ]);
        }
        $category->delete();

        $notification = array(
            'message' => 'Blog Category Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    ////// All Blog Post

    public function BlogPost()
    {
        $post = BlogPost::latest()->get();
        return view('admin.backend.post.all_post', compact('post'));
    }

    public function AddBlogPost()
    {
        $blogcat = BlogCategory::latest()->get();
        return view('admin.backend.post.add_post', compact('blogcat'));
    }

    public function StoreBlogPost(Request $request)
    {
        $request->validate(['post_title' => 'required|string|max:255', 'post_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $image = $request->file('post_image');
        $name_gen = hexdec(uniqid()). '.'. $image->extension();
        Image::read($image)->resize(370,246)->save('upload/post/'. $name_gen);
        $save_url = 'upload/post/'. $name_gen;

        BlogPost::insert([
            'blogcat_id' => $request->blogcat_id,
            'post_title' => $request->post_title,
            'post_slug' => \App\Support\Slug::unique('blog_posts', 'post_slug', $request->post_title),
            'post_image' => $save_url,
            'long_descp' => $request->long_descp,
            'post_tags' => $request->post_tags,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Blog Post Inserted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->route('blog.post')->with($notification);
    }

    public function EditBlogPost($id)
    {
        $blogcat = BlogCategory::latest()->get();
        $post = BlogPost::findOrFail($id);
        return view('admin.backend.post.edit_post', compact('post','blogcat'));
    }

    public function UpdateBlogPost(Request $request)
    {
        $request->validate(['post_title' => 'required|string|max:255', 'post_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $post_id = $request->id;

        if ($request->file('post_image')) {

            $image = $request->file('post_image');
            $name_gen = hexdec(uniqid()). '.'. $image->extension();
            Image::read($image)->resize(370,246)->save('upload/post/'. $name_gen);
            $save_url = 'upload/post/'. $name_gen;

            BlogPost::findOrFail($post_id)->update([
                'blogcat_id' => $request->blogcat_id,
                'post_title' => $request->post_title,
                'post_slug' => \App\Support\Slug::unique('blog_posts', 'post_slug', $request->post_title, $post_id),
                'post_image' => $save_url,
                'long_descp' => $request->long_descp,
                'post_tags' => $request->post_tags,
                'created_at' => Carbon::now(),
            ]);

            $notification = array(
                'message' => 'Blog Post Updated Successfully!',
                'alert-type' => 'success'
            );

            return redirect()->route('blog.post')->with($notification);
        } else {
            BlogPost::findOrFail($post_id)->update([
                'blogcat_id' => $request->blogcat_id,
                'post_title' => $request->post_title,
                'post_slug' => \App\Support\Slug::unique('blog_posts', 'post_slug', $request->post_title, $post_id),
                'long_descp' => $request->long_descp,
                'post_tags' => $request->post_tags,
                'created_at' => Carbon::now(),
            ]);

            $notification = array(
                'message' => 'Blog Post Updated Successfully!',
                'alert-type' => 'success'
            );

            return redirect()->route('blog.post')->with($notification);
        }
    }

    public function DeleteBlogPost($id)
    {
        $item = BlogPost::findOrFail($id);
        // Safe delete: only inside public/upload, and a missing file is not an error.
        \App\Support\Uploads::delete($item->post_image);

        $item->delete();

        $notification = array(
            'message' => 'Blog Post Deleted Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function BlogDetails($slug)
    {
        $blog = BlogPost::with('blog_category')->where('post_slug', $slug)->firstOrFail();
        $tags_all = array_values(array_filter(array_map('trim', explode(',', (string) $blog->post_tags))));
        $bcategory = BlogCategory::withCount('posts')->orderBy('category_name')->get();
        $post = BlogPost::where('id', '!=', $blog->id)->latest()->limit(3)->get();

        // Approved comments with their approved replies.
        $comments = Comment::with(['user:id,name,photo,role', 'replies.user:id,name,photo,role'])
            ->where('blogpost_id', $blog->id)->where('status', '1')->latest()->get();

        return view('site.blog.show', compact('blog', 'tags_all', 'bcategory', 'post', 'comments'));
    }

    public function BlogCatList($id)
    {
        $breadcat = BlogCategory::findOrFail($id);
        $blog = BlogPost::where('blogcat_id', $breadcat->id)->latest()->paginate(9);
        $bcategory = BlogCategory::withCount('posts')->orderBy('category_name')->get();

        return view('site.blog.index', compact('blog', 'breadcat', 'bcategory'));
    }

    public function BlogList()
    {
        $blog = BlogPost::latest()->paginate(9);
        $bcategory = BlogCategory::withCount('posts')->orderBy('category_name')->get();
        $breadcat = null;

        return view('site.blog.index', compact('blog', 'breadcat', 'bcategory'));
    }

    public function StoreComment(Request $request)
    {
        $request->validate([
            'blogpost_id' => ['required', 'integer', 'exists:blog_posts,id'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        Comment::insert([
            'blogpost_id' => $request->blogpost_id,
            'user_id' => Auth::id(),
            'comment' => $request->comment,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Comment Will Approved By Admin',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function StoreReply(Request $request)
    {
        $request->validate([
            'comment_id' => ['required', 'integer'],
            'reply' => ['required', 'string', 'max:2000'],
        ]);

        // Replies only to an approved comment; the post comes from that comment.
        $comment = Comment::where('status', '1')->findOrFail($request->comment_id);

        Reply::insert([
            'blogpost_id' => $comment->blogpost_id,
            'comment_id' => $comment->id,
            'user_id' => Auth::id(),
            'reply' => $request->reply,
            'created_at' => Carbon::now(),
        ]);

        $notification = array(
            'message' => 'Reply Will Approved By Admin',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AdminPendingComment()
    {
        $comment = Comment::where('status',0)->orderBy('id','DESC')->get();
        $reply = Reply::where('status',0)->orderBy('id','DESC')->get();
        return view('admin.backend.comment.pending_comment', compact('comment','reply'));
    }

    public function UpdateCommentStatus(Request $request)
    {
        $data = $request->validate([
            'comment_id' => ['required', 'integer'],
            'is_checked' => ['required', 'in:0,1'],
        ]);

        $comment = Comment::findOrFail($data['comment_id']);
        $comment->status = (int) $data['is_checked'];
        $comment->save();

        return response()->json(['message' => 'Comment Status Updated Successfully']);
    }

    public function UpdateReplyStatus(Request $request)
    {
        $data = $request->validate([
            'reply_id' => ['required', 'integer'],
            'is_checked' => ['required', 'in:0,1'],
        ]);

        $reply = Reply::findOrFail($data['reply_id']);
        $reply->status = (int) $data['is_checked'];
        $reply->save();

        return response()->json(['message' => 'Reply Status Updated Successfully']);
    }

    public function AdminActiveComment()
    {
        $comment = Comment::where('status',1)->orderBy('id','DESC')->get();
        $reply = Reply::where('status',1)->orderBy('id','DESC')->get();
        return view('admin.backend.comment.active_comment', compact('comment','reply'));
    }
}
