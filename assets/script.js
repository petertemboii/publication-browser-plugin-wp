document.addEventListener('DOMContentLoaded', function () {
    const topicCol = document.getElementById('topic-column');
    const yearCol = document.getElementById('year-column');
    const pubCol = document.getElementById('pub-column');

    const basePath = typeof wpApiSettings !== 'undefined' ? wpApiSettings.root : '/wp-json/';

    // Helper: smooth scroll into view
    function scrollToEl(el) {
        setTimeout(() => {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100); // short delay ensures DOM is updated
    }

    // INITIAL placeholders
    yearCol.innerHTML = '<h3>Years</h3><p style="color:gray;">Select a topic to view years</p>';
    pubCol.innerHTML = '<h3>Publications</h3><p style="color:gray;">Select a topic and year to view publications</p>';

    // Load topics
    fetch(`${basePath}wp/v2/publication_topic?per_page=100`)
        .then(res => {
            if (!res.ok) throw new Error("Failed to fetch topics");
            return res.json();
        })
        .then(topics => {
            if (topics.length === 0) {
                topicCol.innerHTML += '<p>No topics found.</p>';
                return;
            }

            topics.forEach(topic => {
                const div = document.createElement('div');
                div.className = 'item';
                div.textContent = `${topic.name} (${topic.count})`;
                div.dataset.slug = topic.slug;

                div.addEventListener('click', () => {
                    document.querySelectorAll('#topic-column .item').forEach(item => item.classList.remove('selected'));
                    div.classList.add('selected');
                    loadYears(topic.slug);
                    scrollToEl(yearCol); // 👈 scroll to years column
                });

                topicCol.appendChild(div);
            });
        })
        .catch(err => {
            console.error("Topic fetch error:", err);
            topicCol.innerHTML += '<p>Error loading topics. Please check your internet connection.</p>';
        });

    function loadYears(topicSlug) {
        yearCol.innerHTML = '<h3>Years</h3>';
        pubCol.innerHTML = '<h3>Publications</h3><p style="color:gray;">Select a year to view publications</p>';

        fetch(`${basePath}pub/v1/publications?topic=${topicSlug}`)
            .then(res => {
                if (!res.ok) throw new Error("Failed to fetch years");
                return res.json();
            })
            .then(data => {
                const yearMap = {};
                data.forEach(pub => {
                    const yr = pub.year;
                    if (yr) {
                        yearMap[yr] = (yearMap[yr] || 0) + 1;
                    }
                });

                const sortedYears = Object.keys(yearMap).sort((a, b) => parseInt(b) - parseInt(a)).reverse();

                if (sortedYears.length === 0) {
                    yearCol.innerHTML += '<p>No years found.</p>';
                    return;
                }

                sortedYears.forEach(year => {
                    const div = document.createElement('div');
                    div.className = 'item';
                    div.textContent = `${year} (${yearMap[year]})`;
                    div.dataset.topic = topicSlug;
                    div.dataset.year = year;

                    div.addEventListener('click', () => {
                        document.querySelectorAll('#year-column .item').forEach(item => item.classList.remove('selected'));
                        div.classList.add('selected');
                        loadPublications(topicSlug, year);
                        scrollToEl(pubCol); // 👈 scroll to publications column
                    });

                    yearCol.appendChild(div);
                });
            })
            .catch(err => {
                console.error("Year fetch error:", err);
                yearCol.innerHTML += '<p>Error loading years. Please check your internet connection.</p>';
            });
    }

    function loadPublications(topic, year) {
        pubCol.innerHTML = '<h3>Publications</h3>';

        fetch(`${basePath}pub/v1/publications?topic=${topic}&year=${year}`)
            .then(res => {
                if (!res.ok) throw new Error("Failed to fetch publications");
                return res.json();
            })
            .then(data => {
                if (!data.length) {
                    pubCol.innerHTML += '<p>No publications found.</p>';
                    return;
                }

                const ul = document.createElement('ul');
                data.forEach(pub => {
                    const li = document.createElement('li');
                    li.innerHTML = `<a href="${pub.link}" target="_blank" rel="noopener noreferrer" style="font-size: 16px;">${pub.title}</a> — <em>${pub.author}</em> (${pub.year})`;
                    ul.appendChild(li);
                });
                pubCol.appendChild(ul);
            })
            .catch(err => {
                console.error("Publications fetch error:", err);
                pubCol.innerHTML += '<p>Error loading publications. Please check your internet connection.</p>';
            });
    }
});
