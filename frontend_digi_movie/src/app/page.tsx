
import { Film, Ticket, CalendarDays } from "lucide-react";

export default function Home() {
  return (
    <main className="min-h-screen bg-[#0b0b0f] text-white">
      <header className="border-b border-[#2b2b35] px-6 py-5">
        <div className="mx-auto flex max-w-7xl items-center justify-between">
          <h1 className="text-2xl font-bold">
            DIGI<span className="text-[#e50914]">_MOVIE</span>
          </h1>

          <nav className="hidden gap-8 text-sm text-gray-300 md:flex">
            <a href="#">Home</a>
            <a href="#">Movies</a>
            <a href="#">Cinemas</a>
            <a href="#">My Bookings</a>
          </nav>

          <button className="rounded-lg bg-[#e50914] px-5 py-2 font-semibold hover:bg-[#b80710]">
            Sign In
          </button>
        </div>
      </header>

      <section className="mx-auto max-w-7xl px-6 py-24">
        <p className="mb-4 font-semibold tracking-widest text-[#e50914]">
          WELCOME TO DIGI_MOVIE
        </p>

        <h2 className="max-w-3xl text-5xl font-bold leading-tight md:text-7xl">
          Your Movie.
          <span className="text-[#e50914]"> Your Experience.</span>
        </h2>

        <p className="mt-6 max-w-xl text-gray-400">
          Discover movies, explore cinema branches, choose your seats,
          and book your tickets online.
        </p>

        <button className="mt-9 rounded-lg bg-[#e50914] px-8 py-4 font-bold hover:bg-[#b80710]">
          Explore Movies
        </button>

        <div className="mt-20 grid gap-6 md:grid-cols-3">
          {[
            { icon: Film, title: "Movies", desc: "Explore available movies." },
            { icon: CalendarDays, title: "Showtimes", desc: "Find your preferred showtime." },
            { icon: Ticket, title: "Booking", desc: "Book your cinema seats online." },
          ].map((item) => (
            <div
              key={item.title}
              className="rounded-xl border border-[#2b2b35] bg-[#15151d] p-7"
            >
              <item.icon className="mb-5 h-9 w-9 text-[#e50914]" />
              <h3 className="text-xl font-bold">{item.title}</h3>
              <p className="mt-2 text-gray-400">{item.desc}</p>
            </div>
          ))}
        </div>
      </section>
    </main>
  );
}
