<?php

namespace App\Http\Controllers\Concerns;

trait PublishesLandingContentActions
{
    public function publish(int $id)
    {
        $this->service->publish($id, auth()->id());

        return back()->with('success', 'Konten berhasil dipublikasikan.');
    }

    public function unpublish(int $id)
    {
        $this->service->unpublish($id);

        return back()->with('success', 'Konten berhasil dikembalikan ke draft.');
    }

    public function archive(int $id)
    {
        $this->service->archive($id);

        return back()->with('success', 'Konten berhasil diarsipkan.');
    }
}
