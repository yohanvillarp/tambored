#!/usr/bin/env python3
"""Prime the TYPO3 page cache from the public production page sitemaps."""

from argparse import ArgumentParser
from urllib.error import URLError
from urllib.parse import unquote, urlsplit
from urllib.request import HTTPRedirectHandler, Request, build_opener
from xml.etree import ElementTree

HOSTS = ("cauce.nikelyh.com", *(
    f"{portal}.cauce.nikelyh.com" for portal in
    ("tambopata", "participa", "transparencia", "servicios", "turismo", "ambiente")
))
NAMESPACE = {"s": "http://www.sitemaps.org/schemas/sitemap/0.9"}
MAX_PAGES_PER_SITE = 50


class NoRedirects(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def public_page(url, host):
    parts = urlsplit(url)
    path = unquote(parts.path).lower()
    return (
        parts.scheme == "https" and parts.netloc == host
        and not parts.query and not parts.fragment
        and all(segment not in (".", "..") for segment in path.split("/"))
        and not path.startswith(("/typo3", "/cauce/api", "/fileadmin", "/_assets", "/sitemap"))
    )


def main():
    parser = ArgumentParser(description=__doc__)
    parser.add_argument("--dry-run", action="store_true", help="List pages without warming them")
    args = parser.parse_args()
    opener = build_opener(NoRedirects())

    def fetch(url, accept):
        request = Request(url, headers={"Accept": accept, "User-Agent": "Cauce-Cache-Warmup/1.0"})
        return opener.open(request, timeout=10)

    warmed = 0
    failures = 0
    for host in HOSTS:
        try:
            with fetch(f"https://{host}/sitemap-type/pages/sitemap.xml", "application/xml") as response:
                sitemap = ElementTree.fromstring(response.read(1024 * 1024))
            candidates = (loc.text for loc in sitemap.findall("s:url/s:loc", NAMESPACE))
            urls = list(dict.fromkeys(url for url in candidates if url and public_page(url, host)))
            if not urls:
                raise ValueError("sitemap without eligible pages")
        except (URLError, OSError, ValueError, ElementTree.ParseError) as error:
            print(f"{host}: {error}")
            failures += 1
            continue

        for url in urls[:MAX_PAGES_PER_SITE]:
            if args.dry_run:
                print(url)
                continue
            try:
                with fetch(url, "text/html") as response:
                    if response.headers.get_content_type() != "text/html":
                        raise ValueError("expected HTML")
                    response.read()
                warmed += 1
            except (URLError, OSError, ValueError) as error:
                print(f"{url}: {error}")
                failures += 1

    if not args.dry_run:
        print(f"Warmed {warmed} public pages; {failures} failures")
    return int(failures > 0)


if __name__ == "__main__":
    raise SystemExit(main())
