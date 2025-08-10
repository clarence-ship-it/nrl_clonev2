const videos = [
  { title: 'Match Highlights: Titans vs Broncos', thumbnail: 'images/video1.jpg' },
  { title: 'Top 5 Moments This Week', thumbnail: 'images/video2.jpg' },
];

const newsArticles = [
  { title: 'Player X Signs Extension', image: 'images/news1.jpg', summary: 'Exciting times ahead for fans of Player X!' },
  { title: 'Team Y Upsets the Ladder', image: 'images/news2.jpg', summary: 'A thrilling match ends in a surprise victory.' },
];

// Populate carousel
const carouselContainer = document.querySelector('.carousel-container');
videos.forEach(video => {
  const el = document.createElement('div');
  el.className = 'video-item';
  el.innerHTML = `<img src="${video.thumbnail}" /><p>${video.title}</p>`;
  carouselContainer.appendChild(el);
});

// Populate news
const newsContainer = document.querySelector('.news-container');
newsArticles.forEach(article => {
  const el = document.createElement('div');
  el.className = 'news-item';
  el.innerHTML = `<img src="${article.image}" /><h3>${article.title}</h3><p>${article.summary}</p>`;
  newsContainer.appendChild(el);
});
